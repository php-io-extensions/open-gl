<?php

declare(strict_types=1);

/** A texture-backed framebuffer, bound as both read and draw. */
function textureFramebuffer(int $width = 8, int $height = 8): array
{
    glContext();
    glGenTextures(1, $textures);
    glBindTexture(GL_TEXTURE_2D, $textures[0]);
    glTexImage2D(GL_TEXTURE_2D, 0, GL_RGBA8, $width, $height, 0, GL_RGBA, GL_UNSIGNED_BYTE, null);
    glTexParameteri(GL_TEXTURE_2D, GL_TEXTURE_MIN_FILTER, GL_NEAREST);
    glGenFramebuffers(1, $framebuffers);
    glBindFramebuffer(GL_FRAMEBUFFER, $framebuffers[0]);
    glFramebufferTexture2D(GL_FRAMEBUFFER, GL_COLOR_ATTACHMENT0, GL_TEXTURE_2D, $textures[0], 0);

    return [$framebuffers[0], $textures[0]];
}

it('uploads into a texture and reads the framebuffer back into an address', function (): void {
    [$framebuffer, $texture] = textureFramebuffer(4, 2);
    $bytes = random_bytes(32);
    glPixelStorei(GL_UNPACK_ALIGNMENT, 4);
    glTexSubImage2D(GL_TEXTURE_2D, 0, 0, 0, 4, 2, GL_RGBA, GL_UNSIGNED_BYTE, $bytes);

    expect(glCheckFramebufferStatus(GL_FRAMEBUFFER))->toBe(GL_FRAMEBUFFER_COMPLETE)
        ->and(readPixels(0, 0, 4, 2, GL_RGBA, GL_UNSIGNED_BYTE, 32))->toBe($bytes);

    glDeleteFramebuffers(1, [$framebuffer]);
    glDeleteTextures(1, [$texture]);
});

it('uploads BGRA pixels, which read back as RGBA with red and blue swapped', function (): void {
    [$framebuffer, $texture] = textureFramebuffer(2, 1);
    glPixelStorei(GL_UNPACK_ALIGNMENT, 4);
    glTexSubImage2D(GL_TEXTURE_2D, 0, 0, 0, 2, 1, GL_BGRA, GL_UNSIGNED_BYTE, "\x01\x02\x03\x04\x11\x12\x13\x14");

    expect(readPixels(0, 0, 2, 1, GL_RGBA, GL_UNSIGNED_BYTE, 8))->toBe("\x03\x02\x01\x04\x13\x12\x11\x14");

    glDeleteFramebuffers(1, [$framebuffer]);
    glDeleteTextures(1, [$texture]);
})->skip(! defined('GL_BGRA'), 'GL_BGRA is desktop OpenGL; the OpenGL ES header has none');

/** Whether the current context lists the extension, by glGetStringi over GL_NUM_EXTENSIONS. */
function contextHasExtension(string $extension): bool
{
    glContext();
    glGetIntegerv(GL_NUM_EXTENSIONS, $count);
    for ($index = 0; $index < $count[0]; $index++) {
        if (glGetStringi(GL_EXTENSIONS, $index) === $extension) {
            return true;
        }
    }

    return false;
}

it('uploads BGRA pixels through EXT_texture_format_BGRA8888, which read back as RGBA with red and blue swapped', function (): void {
    if (! contextHasExtension('GL_EXT_texture_format_BGRA8888')) {
        $this->markTestSkipped('the context does not list GL_EXT_texture_format_BGRA8888');
    }
    glContext();
    glGenTextures(1, $textures);
    glBindTexture(GL_TEXTURE_2D, $textures[0]);
    glTexImage2D(GL_TEXTURE_2D, 0, GL_BGRA_EXT, 2, 1, 0, GL_BGRA_EXT, GL_UNSIGNED_BYTE, null);
    glTexParameteri(GL_TEXTURE_2D, GL_TEXTURE_MIN_FILTER, GL_NEAREST);
    glGenFramebuffers(1, $framebuffers);
    glBindFramebuffer(GL_FRAMEBUFFER, $framebuffers[0]);
    glFramebufferTexture2D(GL_FRAMEBUFFER, GL_COLOR_ATTACHMENT0, GL_TEXTURE_2D, $textures[0], 0);
    glPixelStorei(GL_UNPACK_ALIGNMENT, 4);
    glTexSubImage2D(GL_TEXTURE_2D, 0, 0, 0, 2, 1, GL_BGRA_EXT, GL_UNSIGNED_BYTE, "\x01\x02\x03\x04\x11\x12\x13\x14");

    expect(glCheckFramebufferStatus(GL_FRAMEBUFFER))->toBe(GL_FRAMEBUFFER_COMPLETE)
        ->and(readPixels(0, 0, 2, 1, GL_RGBA, GL_UNSIGNED_BYTE, 8))->toBe("\x03\x02\x01\x04\x13\x12\x11\x14");

    glDeleteFramebuffers(1, $framebuffers);
    glDeleteTextures(1, $textures);
})->skip(! defined('GL_BGRA_EXT'), 'GL_BGRA_EXT is an OpenGL ES extension constant; the desktop OpenGL header has none');

it('rejects a short upload even when the texture spans 4 GiB', function (): void {
    glContext();
    // 16K square RGBA32F takes 2^32 bytes. The size check runs before GL allocates storage.
    expect(fn () => glTexImage2D(GL_TEXTURE_2D, 0, GL_RGBA32F, 16384, 16384, 0, GL_RGBA, GL_FLOAT, ''))
        ->toThrow(ValueError::class, 'must hold');
});

it('sizes strings by the pixel-store alignment and row length', function (): void {
    [$framebuffer, $texture] = textureFramebuffer(3, 2);
    glPixelStorei(GL_UNPACK_ALIGNMENT, 8);
    // 3 RGB pixels = 9 bytes a row, padded to 16: 16 + 9 = 25 bytes for two rows.
    expect(fn () => glTexSubImage2D(GL_TEXTURE_2D, 0, 0, 0, 3, 2, GL_RGB, GL_UNSIGNED_BYTE, str_repeat("\0", 24)))->toThrow(ValueError::class, 'must hold 25 bytes, 24 given');
    glTexSubImage2D(GL_TEXTURE_2D, 0, 0, 0, 3, 2, GL_RGB, GL_UNSIGNED_BYTE, str_repeat("\x7f", 25));
    // OpenGL ES rejects GL_RGB into a sized GL_RGBA8 texture. Desktop GL accepts it.
    // The 25-byte string went through; drop GL's error so it cannot fail a later glGetError().
    glGetError();

    glPixelStorei(GL_UNPACK_ALIGNMENT, 4);
    glDeleteFramebuffers(1, [$framebuffer]);
    glDeleteTextures(1, [$texture]);
});

it('sizes strings by the pixel-store skips too', function (): void {
    [$framebuffer, $texture] = textureFramebuffer(3, 2);
    glPixelStorei(GL_UNPACK_SKIP_ROWS, 1);
    glPixelStorei(GL_UNPACK_SKIP_PIXELS, 2);
    // Row 12 bytes; one row and two pixels skipped first: 12 + 8 + 12 + 12 = 44.
    expect(fn () => glTexSubImage2D(GL_TEXTURE_2D, 0, 0, 0, 3, 2, GL_RGBA, GL_UNSIGNED_BYTE, str_repeat("\0", 24)))->toThrow(ValueError::class, 'must hold 44 bytes, 24 given');
    glTexSubImage2D(GL_TEXTURE_2D, 0, 0, 0, 3, 2, GL_RGBA, GL_UNSIGNED_BYTE, str_repeat("\0", 20).str_repeat("\x11\x22\x33\x44", 6));
    glPixelStorei(GL_UNPACK_SKIP_ROWS, 0);
    glPixelStorei(GL_UNPACK_SKIP_PIXELS, 0);

    expect(readPixels(0, 0, 3, 2, GL_RGBA, GL_UNSIGNED_BYTE, 24))->toBe(str_repeat("\x11\x22\x33\x44", 6))
        ->and(glGetError())->toBe(GL_NO_ERROR);
    glDeleteFramebuffers(1, [$framebuffer]);
    glDeleteTextures(1, [$texture]);
});

it('sizes every format and type pair of the pixel tables', function (int $format, int $type, int $bytes): void {
    [$framebuffer, $texture] = textureFramebuffer(2, 2);
    glPixelStorei(GL_UNPACK_ALIGNMENT, 1);
    $need = 4 * $bytes;

    expect(fn () => glTexSubImage2D(GL_TEXTURE_2D, 0, 0, 0, 2, 2, $format, $type, str_repeat("\0", $need - 1)))
        ->toThrow(ValueError::class, "must hold {$need} bytes");

    glPixelStorei(GL_UNPACK_ALIGNMENT, 4);
    glDeleteFramebuffers(1, [$framebuffer]);
    glDeleteTextures(1, [$texture]);
})->with([
    'RGBA bytes' => [GL_RGBA, GL_UNSIGNED_BYTE, 4],
    'RGB bytes' => [GL_RGB, GL_UNSIGNED_BYTE, 3],
    'RED bytes' => [GL_RED, GL_UNSIGNED_BYTE, 1],
    'RG bytes' => [0x8227, GL_UNSIGNED_BYTE, 2],
    'RGBA half floats' => [GL_RGBA, GL_HALF_FLOAT, 8],
    'RGBA floats' => [GL_RGBA, GL_FLOAT, 16],
    'RGBA 10-bit' => [GL_RGBA, GL_UNSIGNED_INT_2_10_10_10_REV, 4],
    'RGB 565' => [GL_RGB, 0x8363, 2],
]);

it('passes a format and type pair GL refuses to GL, which reads nothing', function (): void {
    [$framebuffer, $texture] = textureFramebuffer(2, 2);
    glTexSubImage2D(GL_TEXTURE_2D, 0, 0, 0, 2, 2, GL_RGBA, 0x1234, 'x');

    expect(glGetError())->toBe(0x0500); // GL_INVALID_ENUM
    glDeleteFramebuffers(1, [$framebuffer]);
    glDeleteTextures(1, [$texture]);
});

it('refuses address 0 where GL reads it, and takes it where GL does not', function (): void {
    [$framebuffer, $texture] = textureFramebuffer(4, 2);
    glTexImage2D(GL_TEXTURE_2D, 0, GL_RGBA8, 4, 2, 0, GL_RGBA, GL_UNSIGNED_BYTE, 0);

    expect(glGetError())->toBe(GL_NO_ERROR)
        ->and(fn () => glTexSubImage2D(GL_TEXTURE_2D, 0, 0, 0, 4, 2, GL_RGBA, GL_UNSIGNED_BYTE, 0))->toThrow(ValueError::class, 'must not be address 0')
        ->and(fn () => glReadPixels(0, 0, 4, 2, GL_RGBA, GL_UNSIGNED_BYTE, null))->toThrow(ValueError::class, 'must not be address 0');

    glDeleteFramebuffers(1, [$framebuffer]);
    glDeleteTextures(1, [$texture]);
});

it('takes 0 as an offset into a bound pixel-pack or pixel-unpack buffer', function (): void {
    [$framebuffer, $texture] = textureFramebuffer(4, 2);
    glGenBuffers(1, $buffers);
    glBindBuffer(GL_PIXEL_PACK_BUFFER, $buffers[0]);
    glBufferData(GL_PIXEL_PACK_BUFFER, 32, null, GL_STREAM_READ);

    try {
        glReadPixels(0, 0, 4, 2, GL_RGBA, GL_UNSIGNED_BYTE, 0);
        glBindBuffer(GL_PIXEL_PACK_BUFFER, 0);
        glBindBuffer(GL_PIXEL_UNPACK_BUFFER, $buffers[0]);
        glTexSubImage2D(GL_TEXTURE_2D, 0, 0, 0, 4, 2, GL_RGBA, GL_UNSIGNED_BYTE, 0);
        expect(glGetError())->toBe(GL_NO_ERROR);
    } finally {
        glBindBuffer(GL_PIXEL_PACK_BUFFER, 0);
        glBindBuffer(GL_PIXEL_UNPACK_BUFFER, 0);
        glDeleteBuffers(1, $buffers);
        glDeleteFramebuffers(1, [$framebuffer]);
        glDeleteTextures(1, [$texture]);
    }
});

it('makes a complete 4x framebuffer of renderbuffers', function (): void {
    glContext();
    glGenRenderbuffers(2, $renderbuffers);
    [$color, $stencil] = $renderbuffers;
    glGenFramebuffers(1, $framebuffers);
    glBindFramebuffer(GL_FRAMEBUFFER, $framebuffers[0]);
    glBindRenderbuffer(GL_RENDERBUFFER, $color);
    glRenderbufferStorageMultisample(GL_RENDERBUFFER, 4, GL_RGBA8, 8, 8);
    glFramebufferRenderbuffer(GL_FRAMEBUFFER, GL_COLOR_ATTACHMENT0, GL_RENDERBUFFER, $color);
    glBindRenderbuffer(GL_RENDERBUFFER, $stencil);
    glRenderbufferStorageMultisample(GL_RENDERBUFFER, 4, GL_DEPTH24_STENCIL8, 8, 8);
    glFramebufferRenderbuffer(GL_FRAMEBUFFER, GL_DEPTH_STENCIL_ATTACHMENT, GL_RENDERBUFFER, $stencil);
    glDrawBuffers(1, [GL_COLOR_ATTACHMENT0]);

    expect(glCheckFramebufferStatus(GL_FRAMEBUFFER))->toBe(GL_FRAMEBUFFER_COMPLETE);

    glBindFramebuffer(GL_FRAMEBUFFER, 0);
    glDeleteFramebuffers(1, $framebuffers);
    glDeleteRenderbuffers(2, $renderbuffers);
});

it('makes half-float and 10-bit textures and reads half floats back', function (): void {
    glContext();
    glGenTextures(2, $textures);
    [$texture, $ten] = $textures;
    glBindTexture(GL_TEXTURE_2D, $texture);
    $two = pack('v4', 0x4000, 0x3C00, 0x3800, 0x3C00);
    glTexImage2D(GL_TEXTURE_2D, 0, GL_RGBA16F, 1, 1, 0, GL_RGBA, GL_HALF_FLOAT, $two);
    glGenFramebuffers(1, $framebuffers);
    glBindFramebuffer(GL_FRAMEBUFFER, $framebuffers[0]);
    glFramebufferTexture2D(GL_FRAMEBUFFER, GL_COLOR_ATTACHMENT0, GL_TEXTURE_2D, $texture, 0);
    $complete = glCheckFramebufferStatus(GL_FRAMEBUFFER);
    $back = readPixels(0, 0, 1, 1, GL_RGBA, GL_HALF_FLOAT, 8);
    glBindTexture(GL_TEXTURE_2D, $ten);
    glTexImage2D(GL_TEXTURE_2D, 0, GL_RGB10_A2, 1, 1, 0, GL_RGBA, GL_UNSIGNED_INT_2_10_10_10_REV, null);

    expect($complete)->toBe(GL_FRAMEBUFFER_COMPLETE)
        ->and($back)->toBe($two)
        ->and(glGetError())->toBe(GL_NO_ERROR);
    glBindFramebuffer(GL_FRAMEBUFFER, 0);
    glDeleteFramebuffers(1, $framebuffers);
    glDeleteTextures(2, $textures);
});
