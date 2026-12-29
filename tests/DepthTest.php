<?php

declare(strict_types=1);

/*
 * The depth calls: the whole 8x8 target is covered by one triangle at a depth the uniform names, in
 * a colour, and one pixel is read back. Depth in the buffer is half of clip space's plus a half.
 */
const LAYER_VERTEX = <<<'GLSL'
uniform float depth;
void main() { gl_Position = vec4(gl_VertexID == 1 ? 3.0 : -1.0, gl_VertexID == 2 ? 3.0 : -1.0, depth, 1.0); }
GLSL;

it('tests against the depth it cleared to, writes depth where the mask lets it, and compares as told', function (): void {
    glContext();
    glGenRenderbuffers(2, $renderbuffers);
    glBindRenderbuffer(GL_RENDERBUFFER, $renderbuffers[0]);
    glRenderbufferStorage(GL_RENDERBUFFER, GL_RGBA8, 8, 8);
    glBindRenderbuffer(GL_RENDERBUFFER, $renderbuffers[1]);
    glRenderbufferStorage(GL_RENDERBUFFER, GL_DEPTH24_STENCIL8, 8, 8);
    glGenFramebuffers(1, $framebuffers);
    glBindFramebuffer(GL_FRAMEBUFFER, $framebuffers[0]);
    glFramebufferRenderbuffer(GL_FRAMEBUFFER, GL_COLOR_ATTACHMENT0, GL_RENDERBUFFER, $renderbuffers[0]);
    glFramebufferRenderbuffer(GL_FRAMEBUFFER, GL_DEPTH_STENCIL_ATTACHMENT, GL_RENDERBUFFER, $renderbuffers[1]);
    expect(glCheckFramebufferStatus(GL_FRAMEBUFFER))->toBe(GL_FRAMEBUFFER_COMPLETE);

    $program = glCreateProgram();
    glAttachShader($program, compiled(GL_VERTEX_SHADER, LAYER_VERTEX));
    glAttachShader($program, compiled(GL_FRAGMENT_SHADER, FLAT_FRAGMENT));
    glLinkProgram($program);
    glGetProgramiv($program, GL_LINK_STATUS, $ok);
    $ok === GL_TRUE || throw new RuntimeException(programLog($program));
    glGenVertexArrays(1, $arrays);
    glBindVertexArray($arrays[0]);
    glUseProgram($program);
    glViewport(0, 0, 8, 8);
    glEnable(GL_DEPTH_TEST);

    // The clear depth is the one a context starts with: 1, the far value.
    $clear = function (): void {
        glDepthMask(true);
        glClearColor(0.0, 0.0, 0.0, 0.0);
        glClear(GL_COLOR_BUFFER_BIT | GL_DEPTH_BUFFER_BIT);
    };
    $layer = function (float $depth, float $red, float $green) use ($program): string {
        glUniform1f(glGetUniformLocation($program, 'depth'), $depth);
        glUniform4f(glGetUniformLocation($program, 'rgba'), $red, $green, 0.0, 1.0);
        glDrawArrays(GL_TRIANGLES, 0, 3);

        return bin2hex(readPixels(4, 4, 1, 1, GL_RGBA, GL_UNSIGNED_BYTE, 4));
    };

    // Near red is drawn, far green is hidden behind it, and compared the other way green is drawn.
    glDepthFunc(GL_LESS);
    $clear();
    expect($layer(-0.5, 1.0, 0.0))->toBe('ff0000ff')
        ->and($layer(0.5, 0.0, 1.0))->toBe('ff0000ff');
    glDepthFunc(GL_GREATER);
    expect($layer(0.5, 0.0, 1.0))->toBe('00ff00ff');

    // The same with depth not written: green is drawn over red.
    glDepthFunc(GL_LESS);
    $clear();
    glDepthMask(false);
    expect($layer(-0.5, 1.0, 0.0))->toBe('ff0000ff')
        ->and($layer(0.5, 0.0, 1.0))->toBe('00ff00ff')
        ->and(glGetError())->toBe(GL_NO_ERROR);

    glDepthFunc(0);
    expect(glGetError())->toBe(0x0500); // GL_INVALID_ENUM

    glDepthFunc(GL_LESS);
    glDepthMask(true);
    glDisable(GL_DEPTH_TEST);
    glDeleteProgram($program);
    glDeleteVertexArrays(1, $arrays);
    glDeleteFramebuffers(1, $framebuffers);
    glDeleteRenderbuffers(2, $renderbuffers);
});
