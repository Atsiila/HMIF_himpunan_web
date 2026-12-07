import math
import os
import bpy
import bmesh
from mathutils import Vector, Euler

OUT_GLB = r"c:\laragon\www\HMIF_himpunan\public\models\cyber-mascot.glb"
OUT_BLEND = r"c:\laragon\www\HMIF_himpunan\resources\3d\hmif_mascot.blend"
OUT_PREVIEW = r"C:\Users\Lenovo\.gemini\antigravity\brain\688c638f-8689-427e-853a-4f439aae0719\scratch\mascot_preview_v3.png"


def clear_scene():
    bpy.ops.wm.read_factory_settings(use_empty=True)


def make_pbr_material(name, base_color, metallic=0.1, roughness=0.16, emission_color=None, emission_strength=0.0, alpha=1.0):
    mat = bpy.data.materials.new(name=name)
    mat.use_nodes = True
    nodes = mat.node_tree.nodes
    links = mat.node_tree.links
    nodes.clear()

    out = nodes.new("ShaderNodeOutputMaterial")
    out.location = (300, 0)

    bsdf = nodes.new("ShaderNodeBsdfPrincipled")
    bsdf.location = (0, 0)
    bsdf.inputs["Base Color"].default_value = (*base_color, 1.0)
    bsdf.inputs["Metallic"].default_value = metallic
    bsdf.inputs["Roughness"].default_value = roughness
    if "Alpha" in bsdf.inputs:
        bsdf.inputs["Alpha"].default_value = alpha
    if alpha < 1.0:
        mat.blend_method = "BLEND" if hasattr(mat, "blend_method") else "BLEND"

    if emission_color is not None and emission_strength > 0.0:
        if "Emission Color" in bsdf.inputs:
            bsdf.inputs["Emission Color"].default_value = (*emission_color, 1.0)
            bsdf.inputs["Emission Strength"].default_value = emission_strength
        elif "Emission" in bsdf.inputs:
            bsdf.inputs["Emission"].default_value = (*emission_color, 1.0)
            bsdf.inputs["Emission Strength"].default_value = emission_strength

    links.new(bsdf.outputs["BSDF"], out.inputs["Surface"])
    return mat


def set_smooth(obj):
    for poly in obj.data.polygons:
        poly.use_smooth = True


def add_subsurf(obj, levels=2):
    mod = obj.modifiers.new(name="Subsurf", type="SUBSURF")
    mod.levels = levels
    mod.render_levels = levels
    bpy.context.view_layer.objects.active = obj
    bpy.ops.object.modifier_apply(modifier=mod.name)
    set_smooth(obj)


def create_lofted_solid(name, rings_zr_xy, mat, segs=36, cap_top=True, cap_bottom=True):
    """
    Creates a smooth, solid, watertight lofted mesh from a list of (z, rx, ry, x_off, y_off) rings.
    """
    mesh = bpy.data.meshes.new(name)
    obj = bpy.data.objects.new(name, mesh)
    bpy.context.collection.objects.link(obj)

    bm = bmesh.new()
    ring_verts = []
    for z, rx, ry, x_off, y_off in rings_zr_xy:
        verts = []
        for i in range(segs):
            ang = 2.0 * math.pi * i / segs
            x = x_off + rx * math.cos(ang)
            y = y_off + ry * math.sin(ang)
            verts.append(bm.verts.new((x, y, z)))
        ring_verts.append(verts)

    for r_idx in range(len(ring_verts) - 1):
        r0 = ring_verts[r_idx]
        r1 = ring_verts[r_idx + 1]
        for i in range(segs):
            ni = (i + 1) % segs
            bm.faces.new((r0[i], r0[ni], r1[ni], r1[i]))

    if cap_bottom:
        z0, _, _, x0, y0 = rings_zr_xy[0]
        v_bot = bm.verts.new((x0, y0, z0 - 0.01))
        for i in range(segs):
            ni = (i + 1) % segs
            bm.faces.new((ring_verts[0][ni], ring_verts[0][i], v_bot))

    if cap_top:
        zt, _, _, xt, yt = rings_zr_xy[-1]
        v_top = bm.verts.new((xt, yt, zt + 0.01))
        for i in range(segs):
            ni = (i + 1) % segs
            bm.faces.new((ring_verts[-1][i], ring_verts[-1][ni], v_top))

    bmesh.ops.recalc_face_normals(bm, faces=bm.faces[:])
    bm.to_mesh(mesh)
    bm.free()

    add_subsurf(obj, levels=1)
    obj.data.materials.append(mat)
    return obj


def create_uv_sphere(name, radius, location, mat, scale=(1, 1, 1), segs=48, rings=32, rotation=(0, 0, 0)):
    bpy.ops.mesh.primitive_uv_sphere_add(segments=segs, ring_count=rings, radius=radius, location=location, rotation=rotation)
    obj = bpy.context.active_object
    obj.name = name
    obj.scale = scale
    bpy.ops.object.transform_apply(scale=True)
    set_smooth(obj)
    obj.data.materials.append(mat)
    return obj


def create_cylinder(name, radius, depth, location, mat, rotation=(0, 0, 0), verts=36, bevel=0.01):
    bpy.ops.mesh.primitive_cylinder_add(vertices=verts, radius=radius, depth=depth, location=location, rotation=rotation)
    obj = bpy.context.active_object
    obj.name = name
    if bevel > 0:
        mod = obj.modifiers.new(name="Bevel", type="BEVEL")
        mod.width = bevel
        mod.segments = 3
        bpy.context.view_layer.objects.active = obj
        bpy.ops.object.modifier_apply(modifier=mod.name)
    set_smooth(obj)
    obj.data.materials.append(mat)
    return obj


def create_torus(name, major_radius, minor_radius, location, mat, rotation=(0, 0, 0), major_segs=64, minor_segs=20):
    bpy.ops.mesh.primitive_torus_add(
        major_radius=major_radius,
        minor_radius=minor_radius,
        major_segments=major_segs,
        minor_segments=minor_segs,
        location=location,
        rotation=rotation,
    )
    obj = bpy.context.active_object
    obj.name = name
    set_smooth(obj)
    obj.data.materials.append(mat)
    return obj


def create_happy_eye(name, center_x, center_y, center_z, mat):
    curve_data = bpy.data.curves.new(name=f"{name}_curve", type="CURVE")
    curve_data.dimensions = "3D"
    curve_data.resolution_u = 24
    curve_data.bevel_depth = 0.015
    curve_data.bevel_resolution = 6

    spline = curve_data.splines.new("BEZIER")
    spline.bezier_points.add(2)
    pts = [
        (center_x - 0.068, center_y, center_z - 0.022),
        (center_x, center_y - 0.014, center_z + 0.036),
        (center_x + 0.068, center_y, center_z - 0.022),
    ]
    for i, co in enumerate(pts):
        bp = spline.bezier_points[i]
        bp.co = Vector(co)
        bp.handle_left_type = "AUTO"
        bp.handle_right_type = "AUTO"

    obj = bpy.data.objects.new(name, curve_data)
    bpy.context.collection.objects.link(obj)
    bpy.context.view_layer.objects.active = obj
    obj.select_set(True)
    bpy.ops.object.convert(target="MESH")
    set_smooth(obj)
    obj.data.materials.append(mat)
    return obj


def create_collar_v_strip(name, mat):
    """Creates a clean glowing cyan V-collar trim hugging the upper chest."""
    curve_data = bpy.data.curves.new(name=f"{name}_curve", type="CURVE")
    curve_data.dimensions = "3D"
    curve_data.resolution_u = 24
    curve_data.bevel_depth = 0.007
    curve_data.bevel_resolution = 4

    spline = curve_data.splines.new("BEZIER")
    spline.bezier_points.add(2)
    pts = [
        (-0.135, -0.138, 0.725),
        (0.0, -0.205, 0.635),
        (0.135, -0.138, 0.725),
    ]
    for i, co in enumerate(pts):
        bp = spline.bezier_points[i]
        bp.co = Vector(co)
        bp.handle_left_type = "AUTO"
        bp.handle_right_type = "AUTO"

    obj = bpy.data.objects.new(name, curve_data)
    bpy.context.collection.objects.link(obj)
    bpy.context.view_layer.objects.active = obj
    obj.select_set(True)
    bpy.ops.object.convert(target="MESH")
    set_smooth(obj)
    obj.data.materials.append(mat)
    return obj


def create_holo_panel(name, size, location, rotation, mat):
    bpy.ops.mesh.primitive_cube_add(size=1.0, location=location, rotation=rotation)
    obj = bpy.context.active_object
    obj.name = name
    obj.scale = size
    bpy.ops.object.transform_apply(scale=True)
    mod = obj.modifiers.new(name="Bevel", type="BEVEL")
    mod.width = min(size[0], size[1], size[2]) * 0.25
    mod.segments = 2
    bpy.context.view_layer.objects.active = obj
    bpy.ops.object.modifier_apply(modifier=mod.name)
    set_smooth(obj)
    obj.data.materials.append(mat)
    return obj


def bind_to_bone(mesh_obj, armature_obj, bone_name):
    vg = mesh_obj.vertex_groups.new(name=bone_name)
    vg.add([v.index for v in mesh_obj.data.vertices], 1.0, "REPLACE")
    mesh_obj.parent = armature_obj
    mod = mesh_obj.modifiers.new(name="Armature", type="ARMATURE")
    mod.object = armature_obj
    mod.use_vertex_groups = True


def build_mascot():
    clear_scene()

    mat_white = make_pbr_material("Mascot_White", (0.95, 0.97, 0.99), metallic=0.06, roughness=0.14)
    mat_black_gloss = make_pbr_material("Mascot_Black_Gloss", (0.015, 0.02, 0.03), metallic=0.25, roughness=0.06)
    mat_joint_dark = make_pbr_material("Mascot_Joint_Dark", (0.04, 0.05, 0.07), metallic=0.55, roughness=0.28)
    mat_cyan_glow = make_pbr_material(
        "Mascot_Cyan_Glow",
        (0.15, 0.85, 1.0),
        metallic=0.05,
        roughness=0.12,
        emission_color=(0.15, 0.85, 1.0),
        emission_strength=3.8,
    )
    mat_holo_glass = make_pbr_material(
        "Mascot_Holo_Glass",
        (0.18, 0.82, 1.0),
        metallic=0.05,
        roughness=0.08,
        emission_color=(0.18, 0.82, 1.0),
        emission_strength=1.1,
        alpha=0.28,
    )
    mat_holo_line = make_pbr_material(
        "Mascot_Holo_Line",
        (0.45, 0.94, 1.0),
        metallic=0.0,
        roughness=0.1,
        emission_color=(0.35, 0.92, 1.0),
        emission_strength=2.4,
        alpha=0.68,
    )

    bone_meshes = {}

    def register(bone_name, obj):
        bone_meshes.setdefault(bone_name, []).append(obj)

    # ---------------- COMPACT CONTINUOUS BODY (ONE SEAMLESS SILHOUETTE) ----------------
    # Lower pod: smooth U-shaped rounded bottom up to waist seam (z=0.25 -> 0.51)
    lower_rings = [
        (0.255, 0.055, 0.050, 0.0, 0.0),
        (0.295, 0.115, 0.105, 0.0, 0.0),
        (0.360, 0.168, 0.150, 0.0, 0.0),
        (0.435, 0.200, 0.178, 0.0, 0.0),
        (0.505, 0.212, 0.188, 0.0, 0.0),
    ]
    register("Body", create_lofted_solid("Lower_Pod_White", lower_rings, mat_white))

    # Dark glossy front V-panel on lower pod (flush & clean)
    lower_dark_rings = [
        (0.265, 0.038, 0.045, 0.0, -0.016),
        (0.320, 0.068, 0.105, 0.0, -0.026),
        (0.390, 0.102, 0.148, 0.0, -0.030),
        (0.460, 0.132, 0.172, 0.0, -0.030),
        (0.502, 0.148, 0.178, 0.0, -0.028),
    ]
    register("Body", create_lofted_solid("Lower_Pod_Front_Dark", lower_dark_rings, mat_black_gloss))

    # Upper chest: continues seamlessly from waist (z=0.515 -> 0.745)
    chest_rings = [
        (0.515, 0.214, 0.190, 0.0, 0.0),
        (0.575, 0.236, 0.204, 0.0, 0.0),
        (0.645, 0.242, 0.202, 0.0, 0.0),
        (0.705, 0.215, 0.180, 0.0, 0.0),
        (0.745, 0.145, 0.130, 0.0, 0.0),
    ]
    register("Chest", create_lofted_solid("Torso_Chest_White", chest_rings, mat_white))

    # Flush dark V-collar at top of chest
    collar_dark_rings = [
        (0.642, 0.095, 0.165, 0.0, -0.042),
        (0.688, 0.135, 0.172, 0.0, -0.036),
        (0.732, 0.155, 0.158, 0.0, -0.026),
        (0.752, 0.132, 0.125, 0.0, -0.010),
    ]
    register("Chest", create_lofted_solid("Collar_Dark", collar_dark_rings, mat_black_gloss))
    register("Chest", create_collar_v_strip("Collar_Cyan_Trim", mat_cyan_glow))

    # ---------------- SHORT COMPACT NECK ----------------
    register("Neck", create_cylinder("Neck_Core", 0.110, 0.10, (0, 0, 0.785), mat_joint_dark, bevel=0.012))

    # ---------------- HEAD (Big Cute Rounded Pill) ----------------
    register("Head", create_uv_sphere("Head_White", 0.34, (0, 0, 1.015), mat_white, scale=(1.18, 0.94, 0.88)))
    register("Head", create_uv_sphere("Head_Top_Cap", 0.22, (0, 0.01, 1.220), mat_black_gloss, scale=(1.02, 0.80, 0.48)))
    register("Head", create_uv_sphere("Head_Visor", 0.285, (0, -0.105, 1.000), mat_black_gloss, scale=(1.08, 0.84, 0.74)))
    register("Head", create_happy_eye("Eye_L", 0.105, -0.345, 1.020, mat_cyan_glow))
    register("Head", create_happy_eye("Eye_R", -0.105, -0.345, 1.020, mat_cyan_glow))

    for side, sgn in [("L", 1.0), ("R", -1.0)]:
        register("Head", create_cylinder(f"Ear_White_{side}", 0.135, 0.075, (0.385 * sgn, 0, 1.010), mat_white, rotation=(0, math.radians(90), 0), bevel=0.028))
        register("Head", create_cylinder(f"Ear_Dark_{side}", 0.10, 0.082, (0.395 * sgn, 0, 1.010), mat_black_gloss, rotation=(0, math.radians(90), 0), bevel=0.015))
        register("Head", create_torus(f"Ear_Cyan_Ring_{side}", 0.095, 0.010, (0.432 * sgn, 0, 1.010), mat_cyan_glow, rotation=(0, math.radians(90), 0)))

    # ---------------- FLOATING HALO ----------------
    register("Halo", create_torus("Head_Halo", 0.255, 0.016, (0, 0, 1.405), mat_cyan_glow, major_segs=72, minor_segs=20))

    # ---------------- SCULPTED SOLID ARMS (LEFT +X, RIGHT -X) ----------------
    for side, sgn in [("L", 1.0), ("R", -1.0)]:
        # Tight shoulder joint tucked into chest
        register(f"UpperArm_{side}", create_uv_sphere(f"Shoulder_Joint_{side}", 0.072, (0.215 * sgn, 0, 0.655), mat_joint_dark))

        # Sculpted shoulder pauldron + upper arm sleeve (continuous lofted shell)
        pauldron_rings = [
            (0.575, 0.068, 0.074, 0.275 * sgn, 0.0),
            (0.625, 0.078, 0.084, 0.268 * sgn, 0.0),
            (0.675, 0.082, 0.086, 0.252 * sgn, 0.0),
            (0.710, 0.064, 0.068, 0.232 * sgn, 0.0),
        ]
        register(f"UpperArm_{side}", create_lofted_solid(f"Shoulder_Pauldron_{side}", pauldron_rings, mat_white))

        # Inner dark upper-arm mechanical core (elbow connector)
        upper_core_rings = [
            (0.495, 0.052, 0.054, 0.295 * sgn, 0.0),
            (0.545, 0.056, 0.058, 0.286 * sgn, 0.0),
            (0.605, 0.060, 0.062, 0.274 * sgn, 0.0),
        ]
        register(f"UpperArm_{side}", create_lofted_solid(f"UpperArm_Core_{side}", upper_core_rings, mat_black_gloss))

        # Sculpted continuous forearm-to-mitten gauntlet (solid, smooth, tapered)
        gauntlet_rings = [
            (0.285, 0.048, 0.052, 0.312 * sgn, -0.025),
            (0.325, 0.070, 0.075, 0.318 * sgn, -0.020),
            (0.385, 0.085, 0.088, 0.318 * sgn, -0.012),
            (0.445, 0.082, 0.084, 0.312 * sgn, -0.006),
            (0.495, 0.066, 0.068, 0.302 * sgn, -0.002),
            (0.520, 0.048, 0.050, 0.296 * sgn, 0.0),
        ]
        register(f"Forearm_{side}", create_lofted_solid(f"Forearm_Gauntlet_{side}", gauntlet_rings, mat_white))

        # Dark sculpted hand tip integrated at bottom of gauntlet
        hand_rings = [
            (0.268, 0.036, 0.042, 0.306 * sgn, -0.030),
            (0.295, 0.052, 0.058, 0.310 * sgn, -0.028),
            (0.325, 0.056, 0.062, 0.314 * sgn, -0.025),
        ]
        register(f"Forearm_{side}", create_lofted_solid(f"Hand_Dark_{side}", hand_rings, mat_black_gloss))

        # Sleek glowing cyan trim on outer gauntlet edge
        register(f"Forearm_{side}", create_torus(f"Wrist_Cyan_Glow_{side}", 0.044, 0.008, (0.376 * sgn, -0.018, 0.335), mat_cyan_glow, rotation=(0, math.radians(78 * sgn), 0)))

    # ---------------- HOLOGRAPHIC CODING KEYBOARD & SCREEN (TRANSLUCENT) ----------------
    # Translucent holographic keyboard deck in front of hands
    register("HoloScreen", create_holo_panel("Holo_Keyboard_Deck", (0.46, 0.18, 0.014), (0, -0.34, 0.44), (math.radians(24), 0, 0), mat_holo_glass))
    for row_i, (ry_off, rz_off) in enumerate([(-0.04, -0.016), (0.0, 0.0), (0.04, 0.016)]):
        register("HoloScreen", create_holo_panel(f"Holo_KeyRow_{row_i}", (0.38, 0.022, 0.008), (0, -0.34 + ry_off, 0.448 + rz_off), (math.radians(24), 0, 0), mat_holo_line))

    # Translucent holographic floating code screen
    register("HoloScreen", create_holo_panel("Holo_Code_Panel", (0.44, 0.012, 0.24), (0, -0.44, 0.62), (math.radians(-14), 0, 0), mat_holo_glass))
    code_specs = [
        (-0.07, 0.68, 0.24),
        (-0.04, 0.65, 0.32),
        (-0.08, 0.62, 0.20),
        (-0.03, 0.59, 0.29),
        (-0.09, 0.56, 0.16),
    ]
    for ci, (cx, cz, cw) in enumerate(code_specs):
        register("HoloScreen", create_holo_panel(f"Holo_CodeLine_{ci}", (cw, 0.008, 0.016), (cx, -0.432 + (cz - 0.62) * 0.22, cz), (math.radians(-14), 0, 0), mat_holo_line))

    # ---------------- CREATE ARMATURE (SKELETON) ----------------
    arm_data = bpy.data.armatures.new("HMIF_Mascot_Skeleton")
    arm_obj = bpy.data.objects.new("HMIF_Mascot_Armature", arm_data)
    bpy.context.collection.objects.link(arm_obj)
    bpy.context.view_layer.objects.active = arm_obj
    arm_obj.show_in_front = True

    bpy.ops.object.mode_set(mode="EDIT")
    eb = arm_data.edit_bones

    def add_bone(name, head, tail, parent=None, use_connect=False):
        b = eb.new(name)
        b.head = Vector(head)
        b.tail = Vector(tail)
        if parent is not None:
            b.parent = parent
            b.use_connect = use_connect
        return b

    b_root = add_bone("Root", (0, 0, 0), (0, 0, 0.15))
    b_body = add_bone("Body", (0, 0, 0.25), (0, 0, 0.51), b_root)
    b_chest = add_bone("Chest", (0, 0, 0.51), (0, 0, 0.74), b_body, True)
    b_neck = add_bone("Neck", (0, 0, 0.74), (0, 0, 0.82), b_chest, True)
    b_head = add_bone("Head", (0, 0, 0.82), (0, 0, 1.25), b_neck, True)
    add_bone("Halo", (0, 0, 1.36), (0, 0, 1.48), b_head)

    for side, sgn in [("L", 1.0), ("R", -1.0)]:
        b_ua = add_bone(f"UpperArm_{side}", (0.22 * sgn, 0, 0.655), (0.295 * sgn, 0, 0.505), b_chest)
        add_bone(f"Forearm_{side}", (0.295 * sgn, 0, 0.505), (0.312 * sgn, -0.025, 0.27), b_ua, True)

    add_bone("HoloScreen", (0, -0.34, 0.44), (0, -0.44, 0.62), b_body)

    bpy.ops.object.mode_set(mode="OBJECT")

    for b_name, objs in bone_meshes.items():
        for obj in objs:
            bind_to_bone(obj, arm_obj, b_name)

    # ---------------- SKELETAL ANIMATIONS ----------------
    bpy.context.view_layer.objects.active = arm_obj
    bpy.ops.object.mode_set(mode="POSE")
    pose_bones = arm_obj.pose.bones
    for pb in pose_bones:
        pb.rotation_mode = "XYZ"

    def set_rot(b_name, rx_deg, ry_deg, rz_deg, frame):
        pb = pose_bones[b_name]
        pb.rotation_euler = Euler((math.radians(rx_deg), math.radians(ry_deg), math.radians(rz_deg)), "XYZ")
        pb.keyframe_insert(data_path="rotation_euler", frame=frame)

    def set_loc(b_name, x, y, z, frame):
        pb = pose_bones[b_name]
        pb.location = Vector((x, y, z))
        pb.keyframe_insert(data_path="location", frame=frame)

    def set_scale(b_name, sx, sy, sz, frame):
        pb = pose_bones[b_name]
        pb.scale = Vector((sx, sy, sz))
        pb.keyframe_insert(data_path="scale", frame=frame)

    # Action 1: Idle_Float
    act_idle = bpy.data.actions.new(name="Idle_Float")
    arm_obj.animation_data_create()
    arm_obj.animation_data.action = act_idle

    for f in [1, 31, 61, 91, 121]:
        t = (f - 1) / 120.0 * 2.0 * math.pi
        set_loc("Body", 0, 0, math.sin(t) * 0.04, f)
        set_rot("Chest", math.sin(t) * 2.5, 0, math.cos(t) * 2.0, f)
        set_rot("Head", math.sin(t + 0.5) * 3.5, math.sin(t * 0.5) * 3.0, math.cos(t) * 3.0, f)
        set_loc("Halo", 0, 0, math.sin(t + 1.0) * 0.018, f)
        set_rot("Halo", math.sin(t) * 3.0, math.cos(t) * 3.0, 0, f)
        set_scale("HoloScreen", 0.001, 0.001, 0.001, f)

        set_rot("UpperArm_L", 4 + math.sin(t) * 4, 0, -6 - math.sin(t) * 3, f)
        set_rot("Forearm_L", -10 + math.cos(t) * 5, 0, 0, f)
        set_rot("UpperArm_R", 4 - math.sin(t) * 4, 0, 6 + math.sin(t) * 3, f)
        set_rot("Forearm_R", -10 - math.cos(t) * 5, 0, 0, f)

    track_idle = arm_obj.animation_data.nla_tracks.new()
    track_idle.name = "Idle_Float"
    track_idle.strips.new("Idle_Float", 1, act_idle)

    # Action 2: Wave_Greet
    act_wave = bpy.data.actions.new(name="Wave_Greet")
    arm_obj.animation_data.action = act_wave
    for pb in pose_bones:
        pb.location = (0, 0, 0)
        pb.rotation_euler = (0, 0, 0)
        pb.scale = (1, 1, 1)

    wave_frames = [1, 14, 28, 42, 56, 70, 91]
    for idx, f in enumerate(wave_frames):
        t = (f - 1) / 90.0 * 2.0 * math.pi
        set_loc("Body", 0, 0, math.sin(t * 2) * 0.04, f)
        set_loc("Halo", 0, 0, 0.025 if 14 <= f <= 70 else 0.0, f)
        set_rot("Head", -5 if 14 <= f <= 70 else 0, 0, 8 if 14 <= f <= 70 else 0, f)
        set_rot("Chest", 0, 0, -5 if 14 <= f <= 70 else 0, f)
        set_scale("HoloScreen", 0.001, 0.001, 0.001, f)

        set_rot("UpperArm_L", 4, 0, -8, f)
        set_rot("Forearm_L", -10, 0, 0, f)

        if f in (1, 91):
            set_rot("UpperArm_R", 4, 0, 6, f)
            set_rot("Forearm_R", -10, 0, 0, f)
        else:
            swing = 22 if idx % 2 == 1 else -22
            set_rot("UpperArm_R", -18, 0, 126, f)
            set_rot("Forearm_R", -15, 0, swing, f)

    track_wave = arm_obj.animation_data.nla_tracks.new()
    track_wave.name = "Wave_Greet"
    track_wave.strips.new("Wave_Greet", 1, act_wave)

    # Action 3: Coding_Type (120 frames seamless typing/coding loop with translucent hologram)
    act_code = bpy.data.actions.new(name="Coding_Type")
    arm_obj.animation_data.action = act_code
    for pb in pose_bones:
        pb.location = (0, 0, 0)
        pb.rotation_euler = (0, 0, 0)
        pb.scale = (1, 1, 1)

    code_frames = list(range(1, 122, 10))
    for idx, f in enumerate(code_frames):
        t = (f - 1) / 120.0 * 2.0 * math.pi
        tap_l = math.sin(t * 6.0) * 10.0
        tap_r = math.cos(t * 6.0) * 10.0
        sway_l = math.sin(t * 3.0) * 6.0
        sway_r = math.cos(t * 3.0) * 6.0

        set_loc("Body", 0, 0, math.sin(t * 2.0) * 0.03, f)
        set_rot("Chest", 4.0 + math.sin(t * 2.0) * 1.5, 0, 0, f)
        # Head looks down slightly at the holographic code screen and scans left-right
        set_rot("Head", 12.0 + math.sin(t * 2.0) * 2.0, math.sin(t * 1.0) * 6.0, math.cos(t * 1.0) * 2.0, f)
        set_loc("Halo", 0, 0, math.sin(t * 2.0 + 0.8) * 0.015, f)
        set_rot("Halo", math.sin(t) * 2.5, math.cos(t) * 2.5, 0, f)

        set_scale("HoloScreen", 1.0, 1.0, 1.0, f)
        set_loc("HoloScreen", 0, 0, math.sin(t * 2.0 + 0.4) * 0.012, f)

        # Arms raised forward over the holographic keyboard, alternating typing motions
        set_rot("UpperArm_L", -36.0 + tap_l * 0.35, 0, 14.0 + sway_l * 0.4, f)
        set_rot("Forearm_L", -48.0 + tap_l, 0, 10.0 + sway_l, f)
        set_rot("UpperArm_R", -36.0 + tap_r * 0.35, 0, -14.0 - sway_r * 0.4, f)
        set_rot("Forearm_R", -48.0 + tap_r, 0, -10.0 - sway_r, f)

    track_code = arm_obj.animation_data.nla_tracks.new()
    track_code.name = "Coding_Type"
    track_code.strips.new("Coding_Type", 1, act_code)

    arm_obj.animation_data.action = act_code
    bpy.context.scene.frame_set(31)
    bpy.ops.object.mode_set(mode="OBJECT")

    os.makedirs(os.path.dirname(OUT_BLEND), exist_ok=True)
    bpy.ops.wm.save_as_mainfile(filepath=OUT_BLEND)

    os.makedirs(os.path.dirname(OUT_GLB), exist_ok=True)
    bpy.ops.export_scene.gltf(
        filepath=OUT_GLB,
        export_format="GLB",
        export_animations=True,
        export_skins=True,
        export_materials="EXPORT",
        export_yup=True,
    )

    scene = bpy.context.scene
    scene.render.engine = "BLENDER_EEVEE_NEXT" if "BLENDER_EEVEE_NEXT" in [e.identifier for e in scene.render.bl_rna.properties["engine"].enum_items] else "BLENDER_EEVEE"
    scene.render.resolution_x = 800
    scene.render.resolution_y = 800
    scene.render.film_transparent = True

    world = bpy.data.worlds.new("PreviewWorld")
    scene.world = world
    world.use_nodes = True
    bg = world.node_tree.nodes.get("Background")
    if bg:
        bg.inputs[0].default_value = (0.04, 0.24, 0.28, 1.0)
        bg.inputs[1].default_value = 0.9

    bpy.ops.object.light_add(type="AREA", location=(1.8, -2.5, 2.2))
    key = bpy.context.active_object
    key.data.energy = 160
    key.data.size = 2.5

    bpy.ops.object.light_add(type="POINT", location=(-1.8, 1.4, 1.5))
    rim = bpy.context.active_object
    rim.data.energy = 90
    rim.data.color = (0.15, 0.85, 1.0)

    bpy.ops.object.camera_add(location=(0.55, -2.45, 0.95))
    cam = bpy.context.active_object
    direction = Vector((0, 0, 0.82)) - cam.location
    cam.rotation_euler = direction.to_track_quat("-Z", "Y").to_euler()
    scene.camera = cam

    scene.render.filepath = OUT_PREVIEW
    bpy.ops.render.render(write_still=True)
    print("DONE V3:", OUT_GLB, OUT_PREVIEW)


if __name__ == "__main__":
    build_mascot()
