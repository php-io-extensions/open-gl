# Log

## 2026-12-30

* **Bound**: `GL_R16I`, `GL_RGBA8UI`, `GL_RGBA_INTEGER` and `GL_SHORT`, for textures of signed 16-bit and four-byte whole numbers. Each is in the OpenGL 4.1 and the OpenGL ES 3.0 header. `tests/UniformBlockTest.php` reads both through integer samplers, one with a texel written over by `glTexSubImage2D`. [bindings](api/bindings.md)

## 2026-12-28

* **0.12.1**: the version in `php_opengl.h` and `composer.json`, for the two calls and the constants below.
* **Bound**: the constants a framebuffer of more than one colour needs, and a depth and stencil texture. `GL_COLOR_ATTACHMENT1` to `GL_COLOR_ATTACHMENT7`, `GL_DEPTH_ATTACHMENT`, the limits `GL_MAX_COLOR_ATTACHMENTS` and `GL_MAX_DRAW_BUFFERS`, and the pair `GL_DEPTH_STENCIL` and `GL_UNSIGNED_INT_24_8`. Each is in the OpenGL 4.1 and the OpenGL ES 3.0 header. No function was missing. `tests/TargetTest.php` attaches two colours and a depth and stencil texture, clears both colours with one clear and reads each, and reads the two limits. On a Mac, PHP 8.4 ZTS, OpenGL 4.1: 59 passed, 25 skipped. [bindings](api/bindings.md)
* **Bound**: `glDepthFunc` and `glDepthMask`, core in OpenGL 4.1 and OpenGL ES 3.0, so not guarded; the compare constants were bound already. The clear depth is not bound: a context starts with 1, the far value. `tests/DepthTest.php` draws a near and a far triangle over one another, with depth written and not, and reads the pixel. [bindings](api/bindings.md)

## 2026-12-20

* **0.12.0** uses standard C `offsetof` for PHP 8.6. Pixel upload sizing checks multiplication and addition before a span can wrap on armhf. Mapped addresses may have the sign bit set. [Data](architecture/data.md)
* **Pest 5** uses ext-posi for readback. Tests check a completed fence without a deadline, draw indexed instances into a framebuffer, and compare R32UI bytes with full shader integer precision. The suite no longer relies on an unterminated EGL list or on one OpenGL implementation's error order.
* **Packaging** dispatches the APT and Homebrew builds for version tags. Linux packages depend on Mesa for surfaceless EGL in addition to the linked libraries. macOS uses OpenGL.framework. [Build](runbooks/build.md)

## 2026-12-17

* **Bound**: `glVertexAttribIPointer`, core in OpenGL 4.1 and OpenGL ES 3.0, beside `glVertexAttribPointer` and with its offset as an `int`. `tests/BufferTest.php` feeds each of two instances a `GL_UNSIGNED_INT` attribute that picks its half and its colour. [bindings](api/bindings.md)
* **Tests**: `readPixels()` reads into ext-posi test memory. It used ext-fb's `FbBuffer`, which no machine loads, so nine tests failed before any ran a GL call. 57 passed and 26 skipped on php84 and zhp; the skipped are the probe files, which need a probe build, and Linux's. [data](architecture/data.md)

## 2026-12-03

* **Bound**: `GL_LESS` (0x0201, macOS `gl3.h` line 137, Homebrew `GLES3/gl3.h` line 221), beside the other compare constants, core in OpenGL 4.1 and OpenGL ES 3.0, so not guarded. `tests/SurfaceTest.php` finds it with every stub constant: 2 passed on php84 and zhp. [bindings](api/bindings.md)

## 2026-12-02

* **Bound**: sampler objects `glGenSamplers`, `glBindSampler`, `glSamplerParameteri`, `glDeleteSamplers`; `glVertexAttribDivisor`, `glDrawArraysInstanced`, `glDrawElementsInstanced`; and `GL_FRAMEBUFFER_UNDEFINED`, `GL_SRC_COLOR`, `GL_ONE_MINUS_SRC_COLOR`, `GL_DST_COLOR`, `GL_ONE_MINUS_DST_COLOR`, `GL_DST_ALPHA`, `GL_ONE_MINUS_DST_ALPHA`, `GL_FUNC_SUBTRACT`, `GL_FUNC_REVERSE_SUBTRACT`, `GL_MIN`, `GL_MAX`, `GL_LEQUAL`, `GL_GREATER`, `GL_GEQUAL`, `GL_INCR`, `GL_DECR`, `GL_REPEAT`, `GL_MIRRORED_REPEAT`. Each is core in OpenGL 4.1 and OpenGL ES 3.0 and in both platforms' headers, so none is guarded. `glGenSamplers` and `glDeleteSamplers` take the existing name helpers and their `opengl-list-count` site; no new refusal. `tests/SamplerTest.php` makes, binds, sets and deletes samplers (GL refuses a deleted name and a pname that is no sampler parameter) and reads `GL_FRAMEBUFFER_UNDEFINED` from a windowless context's default framebuffer; `tests/InstancedDrawTest.php` draws two instances placed by `gl_InstanceID` with no vertex buffer and reads one pixel of each, and has GL refuse an index type and an attribute past its limit. 56 passed, 26 skipped on php84 and zhp. [bindings](api/bindings.md)
* **Test**: `tests/SurfaceTest.php` asserts no constant or function that sits inside an `#if`, `#ifdef` or `#ifndef` … `#endif` of a stub, since such a declaration exists only where the platform header has it; everything outside a guard is asserted as before. At 9a27d59 the test failed on macOS with "GL_BGRA_EXT is missing"; it now passes on php84 and zhp, and still fails when an unguarded constant (`GL_FRAMEBUFFER_COMPLETE`) is left out of the build.
* **Bound**: `GL_BGRA_EXT` (EXT_texture_format_BGRA8888), `@cvalue` under `#ifdef GL_BGRA_EXT`; `src/runtime.h` includes `<GLES2/gl2ext.h>` beside the GLES3 header on Linux (both from `libgles-dev`, already required through `glesv2`), and the pixel tables size a `GL_BGRA_EXT` string as four bytes a pixel. Linux only: macOS's header has none. An extension a context may lack: `tests/TextureTest.php` uploads BGRA with it as format and internal format and reads it back swapped, where the constant is defined and the context lists the extension, skipped by name otherwise. Version stays 0.11.1.
* **Bound**: `glGetStringi`, `GL_EXTENSIONS` and `GL_NUM_EXTENSIONS` (core in OpenGL 3.0 and OpenGL ES 3.0, both platforms): a context's own list of its extensions. An index past `GL_NUM_EXTENSIONS` goes to GL, which answers `GL_INVALID_VALUE` and NULL; no refusal site. `tests/ContextTest.php` reads the count and every name below it.
* **Bound**: `GL_BGRA` (core desktop OpenGL 1.2), `@cvalue` under `#ifdef GL_BGRA` in `stubs/gl.stub.php`: it exists on macOS; the Linux build's OpenGL ES 3 header has no `GL_BGRA`, so there it is not defined. The pixel tables already sized `GL_BGRA`. `tests/TextureTest.php` uploads BGRA bytes and reads them back as RGBA with red and blue swapped, skipped by name where the constant is not defined. Version stays 0.11.1.

## 2026-11-06

* **ext-guard**: enrolled; `bindings.json` holds six refusal sites, each with a probe in `tests/Probes` run on a `--enable-opengl-probes` build (`OPENGL_PROBE_OFF=<site>` turns one off): `opengl-no-context` (macOS), `opengl-attrib-terminator` (CGL), `opengl-bytes-length`, `opengl-null-address`, `opengl-list-count`, `opengl-wl-null-window` (Linux). The over-read probes run the crash under libgmalloc on macOS, as glfw's do. [data](architecture/data.md).
* **Dropped refusals**, none of which crashed with the check off on macOS or Linux (x86_64 Ubuntu 24.04, Mesa): released handles, 32-bit and ≥ 0 ranges, negative `glGen*` counts and `eglChooseConfig` size, the `glClientWaitSync` timeout, `wl_egl_window_create` sizes and surface 0, an empty `CGLSetParameter` list, the damage extension string, an unterminated EGL attribute list, the format/type pairs the old table could not size (the table is now complete; GL refuses the rest without reading). The no-context check is macOS only.
* **API, 1:1**: counts are their own parameters (`glDelete*`, `glDrawBuffers`, `glShaderSource` with its `$length`, `glUniformMatrix4fv`, `eglSwapBuffersWithDamageKHR`); `glGen*` and the info logs write by reference; `glReadPixels` writes to an address only (the string mode is gone); `CGLDestroyPixelFormat` returns its `CGLError`, `CGLErrorString` `?string`; `pointer()` is 0 once released, `fromPointer` `?static`; `EGL_DEFAULT_DISPLAY` removed (a pointer cast in C); `eglGetPlatformDisplay` attributes are full `EGLAttrib`; releasing the current context makes no extra call.
* **Fix**: `glGetIntegerv` wrote into a 4-int stack array; Mesa's `GL_COMPRESSED_TEXTURE_FORMATS` (66) smashed the stack. It is sized from the state tables now and returns every value.
* Audit 0. Homebrew PHP 8.4 NTS and ZTS: 61 passed, 8 skipped (Linux only), probe build included. Gaming PC (x86_64, PHP 8.4 NTS, surfaceless EGL): 59 passed, 9 skipped. Not run: the Wayland window tests (no session) and the Pi (unreachable).

## 2026-10-28

* **Version**: 0.11.0 in `PHP_OPENGL_VERSION` (`php_opengl.h`), `AGENTS.md` and the index; `branch-alias` `dev-main` is `0.11.x-dev`. Promoted with the Venusian 0.11 ecosystem. No API or behaviour change. Built and loaded on Homebrew PHP 8.4 NTS and ZTS (25 passed, 5 skipped each), the Pi on 8.4 ZTS (30 passed) and an x86_64 8.4 NTS box (27 passed, 3 skipped).
* **Coverage**: `scripts/support.php` writes `SUPPORT.md` and the README's API badge over the floors: gl.xml's OpenGL 4.1 core profile (each version's requires, its core-profile removes taken away) and OpenGL ES 2.0 / 3.0, egl.xml's EGL 1.0–1.5, at pinned Khronos registry commits, plus every CGL function of the macOS SDK's OpenGL.framework headers (clang AST; Apple deprecates all of OpenGL, so deprecation is not a filter there). Extensions are not counted; a command both dialects share sits under its GL version. Bound when a stub declares the function of the same name. Registries download once into `scripts/.support-cache/` (gitignored); macOS only; `--check` exits 1 when the list or badge is stale. 115 / 579 (19.9%).

## 2026-10-09


## 2026-10-08

EGL window surfaces (`eglCreateWindowSurface`, `wl_egl_window_create/resize/destroy`, wayland-egl now required on Linux), `eglGetConfigAttrib`, `eglSurfaceAttrib`, the colour-space / SMPTE 2086 / CTA 861.3 / float-config constants, `GL_RGBA16F`, `GL_HALF_FLOAT`, `GL_RGB10_A2`, `GL_UNSIGNED_INT_2_10_10_10_REV`; strings sized for half-float and 10-bit pixels. Pi 5 Mesa (labwc) lists `EGL_KHR_gl_colorspace` and `EGL_EXT_pixel_format_float` only: no scRGB, PQ or P3 colour space. Its configs come deepest first (10, 8, 16 bit), and only 8-bit ones take a colour-space attribute; it accepts SMPTE 2086 attributes without listing the extension. Suite: Pi 30 passed; php84/zhp 25 passed, 5 skipped.

EGL swap interval, surface queries, and the swap with damage (`EGL_KHR_swap_buffers_with_damage`, present on the Pi's Mesa through a Wayland EGL window). Creating a GLFW window releases the thread's current context: the test restores the one taken before. Suite: Pi 26 passed; Homebrew PHP 8.4 NTS and ZTS 24 passed, 2 skipped (EGL is the Linux build).

## 2026-10-04

Created the bundle for 0.10.0. The extension binds the shared OpenGL 4.1 core / OpenGL ES 3 calls, CGL on macOS, and EGL on Linux. The suite is 21 tests: 271 assertions on Homebrew PHP 8.4 NTS and ZTS, 298 assertions on the Pi (the EGL stub declares more constants than the CGL stub). Gate: stencil-then-cover triangle, 4× MSAA, blit resolve, read back, on CGL and on surfaceless EGL. The hypotenuse is neither solid colour on either. GLES rejects `GL_RGB` into a `GL_RGBA8` texture; the sizing test drains that error.

## 2026-10-05

Added `eglGetCurrentDisplay()`, `eglGetCurrentSurface()`, `EGL_DRAW` and `EGL_READ`: a caller that switches contexts puts back the display and surfaces with the context. Suite 22 tests on the Mac and the Pi (307 assertions there).

Added the four pixel-store skip constants. Strings for uploads and reads are sized with the skips: a skip left by another caller made `glReadPixels` write past a string sized without them. Suite 23 tests on Homebrew PHP 8.4 NTS and ZTS and the Pi.

## 2026-10-06

Added `GL_DRAW_FRAMEBUFFER_BINDING` and `GL_READ_FRAMEBUFFER_BINDING`: a caller reads which framebuffer a toolkit bound before its render callback. Suite 24 tests on the Mac and the Pi.

## 2026-11-14

Bound uniform blocks: `glGetUniformBlockIndex`, `glUniformBlockBinding`, `glBindBufferRange`, with `GL_UNIFORM_BUFFER`, `GL_UNIFORM_BUFFER_OFFSET_ALIGNMENT`, `GL_MAX_UNIFORM_BLOCK_SIZE` and `GL_INVALID_INDEX`. Added the integer and float texture constants `GL_R8UI`, `GL_R32UI`, `GL_RED_INTEGER`, `GL_RG`, `GL_RG32F`, `GL_RGBA32F`. All are in both GL 4.1 core and ES 3.0; `glTexBuffer` is not (ES 3.2), so it stays unbound. `tests/UniformBlockTest.php`: a block fed from a range at the offset alignment paints its colour, an R32UI texture reads back its exact words through a `usampler2D`, RG32F and RGBA32F texels read back as stored. Suite 47 passed, 25 skipped on Homebrew PHP 8.4 NTS and ZTS; not run on the Pi.
