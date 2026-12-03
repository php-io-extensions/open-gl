<?php

declare(strict_types=1);

it('makes sampler objects, binds one to a texture unit and sets its filters', function (): void {
    glContext();
    glGenSamplers(2, $samplers);

    expect($samplers)->toHaveCount(2)
        ->and($samplers[0])->toBeGreaterThan(0)
        ->and($samplers[1])->not->toBe($samplers[0]);

    glBindSampler(0, $samplers[0]);
    glSamplerParameteri($samplers[0], GL_TEXTURE_MIN_FILTER, GL_NEAREST);
    glSamplerParameteri($samplers[0], GL_TEXTURE_MAG_FILTER, GL_LINEAR);

    expect(glGetError())->toBe(GL_NO_ERROR);

    glBindSampler(0, 0);
    glDeleteSamplers(2, $samplers);
});

it('hands a sampler parameter to GL, which refuses a name that is not a sampler parameter', function (): void {
    glContext();
    glGenSamplers(1, $samplers);

    glSamplerParameteri($samplers[0], GL_TEXTURE_2D, GL_NEAREST);

    expect(glGetError())->toBe(0x0500); // GL_INVALID_ENUM

    glDeleteSamplers(1, $samplers);
});

it('deletes sampler objects, so GL refuses to bind a deleted one', function (): void {
    glContext();
    glGenSamplers(1, $samplers);
    glDeleteSamplers(1, $samplers);

    glBindSampler(0, $samplers[0]);

    expect(glGetError())->toBe(0x0502); // GL_INVALID_OPERATION
});

it('answers GL_FRAMEBUFFER_UNDEFINED for the default framebuffer of a context with no window', function (): void {
    glContext();
    glBindFramebuffer(GL_FRAMEBUFFER, 0);

    expect(glCheckFramebufferStatus(GL_FRAMEBUFFER))->toBe(GL_FRAMEBUFFER_UNDEFINED);
});
