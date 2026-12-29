<?php

declare(strict_types=1);

/*
 * A framebuffer with more than one colour, and depth and stencil held in a texture: the names past
 * the first colour attachment, the depth and stencil pixel pair, and the two limits GL reports.
 */
it('attaches two colours and a depth and stencil texture, clears both colours at once, and reports how many it writes', function (): void {
    glContext();
    glGenTextures(3, $textures);

    foreach ([$textures[0], $textures[1]] as $colour) {
        glBindTexture(GL_TEXTURE_2D, $colour);
        glTexImage2D(GL_TEXTURE_2D, 0, GL_RGBA8, 8, 8, 0, GL_RGBA, GL_UNSIGNED_BYTE, null);
    }

    glBindTexture(GL_TEXTURE_2D, $textures[2]);
    glTexImage2D(GL_TEXTURE_2D, 0, GL_DEPTH24_STENCIL8, 8, 8, 0, GL_DEPTH_STENCIL, GL_UNSIGNED_INT_24_8, null);

    glGenFramebuffers(1, $framebuffers);
    glBindFramebuffer(GL_FRAMEBUFFER, $framebuffers[0]);
    glFramebufferTexture2D(GL_FRAMEBUFFER, GL_COLOR_ATTACHMENT0, GL_TEXTURE_2D, $textures[0], 0);
    glFramebufferTexture2D(GL_FRAMEBUFFER, GL_COLOR_ATTACHMENT1, GL_TEXTURE_2D, $textures[1], 0);
    glFramebufferTexture2D(GL_FRAMEBUFFER, GL_DEPTH_STENCIL_ATTACHMENT, GL_TEXTURE_2D, $textures[2], 0);
    glDrawBuffers(2, [GL_COLOR_ATTACHMENT0, GL_COLOR_ATTACHMENT1]);

    expect(glCheckFramebufferStatus(GL_FRAMEBUFFER))->toBe(GL_FRAMEBUFFER_COMPLETE)
        ->and(glGetError())->toBe(GL_NO_ERROR);

    glViewport(0, 0, 8, 8);
    glClearColor(1.0, 0.0, 0.0, 1.0);
    glClear(GL_COLOR_BUFFER_BIT);

    // Each colour is read by naming it: both took the one clear.
    $read = [];

    foreach ([GL_COLOR_ATTACHMENT0, GL_COLOR_ATTACHMENT1] as $attachment) {
        glReadBuffer($attachment);
        $read[] = bin2hex(readPixels(4, 4, 1, 1, GL_RGBA, GL_UNSIGNED_BYTE, 4));
    }

    glGetIntegerv(GL_MAX_COLOR_ATTACHMENTS, $colours);
    glGetIntegerv(GL_MAX_DRAW_BUFFERS, $buffers);

    // OpenGL ES 3.0 rules at least four of each, and OpenGL 4.1 at least eight.
    expect($read)->toBe(['ff0000ff', 'ff0000ff'])
        ->and($colours[0])->toBeGreaterThanOrEqual(4)
        ->and($buffers[0])->toBeGreaterThanOrEqual(4)
        ->and(GL_COLOR_ATTACHMENT7)->toBe(GL_COLOR_ATTACHMENT0 + 7)
        ->and(GL_DEPTH_ATTACHMENT)->not->toBe(GL_DEPTH_STENCIL_ATTACHMENT)
        ->and(glGetError())->toBe(GL_NO_ERROR);

    glReadBuffer(GL_COLOR_ATTACHMENT0);
    glDeleteFramebuffers(1, $framebuffers);
    glDeleteTextures(3, $textures);
});
