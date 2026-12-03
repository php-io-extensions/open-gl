<?php

declare(strict_types=1);

/*
 * Each instance places itself from gl_VertexID and gl_InstanceID: instance 0 covers the left half of an
 * 8x8 target in red, instance 1 the right half in green. No vertex buffer is read.
 */
const HALVES_VERTEX = <<<'GLSL'
flat out int instance;
void main() {
    vec2 corner = vec2(float(gl_VertexID == 1 || gl_VertexID == 2 || gl_VertexID == 4), float(gl_VertexID >= 2 && gl_VertexID != 3));
    gl_Position = vec4(-1.0 + float(gl_InstanceID) + corner.x, -1.0 + 2.0 * corner.y, 0.0, 1.0);
    instance = gl_InstanceID;
}
GLSL;

const HALVES_FRAGMENT = <<<'GLSL'
flat in int instance;
out vec4 color;
void main() { color = instance == 0 ? vec4(1.0, 0.0, 0.0, 1.0) : vec4(0.0, 1.0, 0.0, 1.0); }
GLSL;

it('draws each instance of an instanced draw', function (): void {
    glContext();
    glGenTextures(1, $textures);
    glBindTexture(GL_TEXTURE_2D, $textures[0]);
    glTexImage2D(GL_TEXTURE_2D, 0, GL_RGBA8, 8, 8, 0, GL_RGBA, GL_UNSIGNED_BYTE, null);
    glGenFramebuffers(1, $framebuffers);
    glBindFramebuffer(GL_FRAMEBUFFER, $framebuffers[0]);
    glFramebufferTexture2D(GL_FRAMEBUFFER, GL_COLOR_ATTACHMENT0, GL_TEXTURE_2D, $textures[0], 0);
    glViewport(0, 0, 8, 8);
    glClearColor(0.0, 0.0, 0.0, 0.0);
    glClear(GL_COLOR_BUFFER_BIT);
    $program = glCreateProgram();
    glAttachShader($program, compiled(GL_VERTEX_SHADER, HALVES_VERTEX));
    glAttachShader($program, compiled(GL_FRAGMENT_SHADER, HALVES_FRAGMENT));
    glLinkProgram($program);
    glGetProgramiv($program, GL_LINK_STATUS, $ok);
    $ok === GL_TRUE || throw new RuntimeException(programLog($program));
    glGenVertexArrays(1, $arrays);
    glBindVertexArray($arrays[0]);
    glUseProgram($program);

    glDrawArraysInstanced(GL_TRIANGLES, 0, 6, 2);

    expect(glGetError())->toBe(GL_NO_ERROR)
        ->and(readPixels(1, 4, 1, 1, GL_RGBA, GL_UNSIGNED_BYTE, 4))->toBe("\xff\x00\x00\xff")
        ->and(readPixels(6, 4, 1, 1, GL_RGBA, GL_UNSIGNED_BYTE, 4))->toBe("\x00\xff\x00\xff");

    glDeleteProgram($program);
    glDeleteVertexArrays(1, $arrays);
    glDeleteFramebuffers(1, $framebuffers);
    glDeleteTextures(1, $textures);
});

it('hands an indexed instanced draw to GL, which refuses an index type it does not take', function (): void {
    glContext();
    glGenVertexArrays(1, $arrays);
    glBindVertexArray($arrays[0]);
    glGenBuffers(1, $buffers);
    glBindBuffer(GL_ELEMENT_ARRAY_BUFFER, $buffers[0]);
    glBufferData(GL_ELEMENT_ARRAY_BUFFER, 12, null, GL_STATIC_DRAW);

    glDrawElementsInstanced(GL_TRIANGLES, 3, GL_FLOAT, 0, 2);

    expect(glGetError())->toBe(0x0500); // GL_INVALID_ENUM

    glDeleteBuffers(1, $buffers);
    glDeleteVertexArrays(1, $arrays);
});

it('sets an attribute divisor, which GL refuses for an attribute past its limit', function (): void {
    glContext();
    glGenVertexArrays(1, $arrays);
    glBindVertexArray($arrays[0]);

    glVertexAttribDivisor(0, 1);
    expect(glGetError())->toBe(GL_NO_ERROR);

    glVertexAttribDivisor(65536, 1);
    expect(glGetError())->toBe(0x0501); // GL_INVALID_VALUE

    glDeleteVertexArrays(1, $arrays);
});
