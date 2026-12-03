<?php

declare(strict_types=1);

/*
 * Every stub declaration is what the loaded extension exposes: the stubs are
 * the source of truth, so a binding missing from the build fails here.
 * gl.stub.php is both platforms; CGL is macOS and EGL is Linux.
 */

function stubFiles(): array
{
    return [
        __DIR__ . '/../stubs/gl.stub.php',
        __DIR__ . '/../stubs/' . (MAC ? 'CGL.stub.php' : 'EGL.stub.php'),
    ];
}

function stubDeclarations(): array
{
    $declared = [];

    foreach (stubFiles() as $stub) {
        $class = null;
        foreach (file($stub) as $line) {
            if (preg_match('/^(?:final\s+)?(?:class|enum)\s+(\w+)/', $line, $m)) {
                $class = $m[1];
                $declared[$class] ??= [];
            } elseif ($class !== null && preg_match('/^\s+(?:public|private)\s+(?:static\s+)?function\s+(\w+)/', $line, $m)) {
                $declared[$class][] = $m[1];
            }
        }
    }

    return $declared;
}

it('exposes every class, enum and method the stubs declare', function (): void {
    foreach (stubDeclarations() as $class => $methods) {
        expect(class_exists($class) || enum_exists($class))->toBeTrue("{$class} is missing");

        foreach ($methods as $method) {
            expect(method_exists($class, $method))->toBeTrue("{$class}::{$method}() is missing");
        }
    }

    foreach (stubFiles() as $stub) {
        $guards = 0;
        foreach (file($stub) as $line) {
            if (preg_match('/^#\s*if(?:n?def)?\b/', $line)) {
                $guards++;
            } elseif (preg_match('/^#\s*endif\b/', $line)) {
                $guards--;
            } elseif ($guards > 0) {
                continue;
            } elseif (preg_match('/^function\s+(\w+)/', $line, $m)) {
                expect(function_exists($m[1]))->toBeTrue("{$m[1]}() is missing");
            } elseif (preg_match('/^const\s+(\w+)/', $line, $m)) {
                expect(defined($m[1]))->toBeTrue("{$m[1]} is missing");
            }
        }
    }
});

it('reports its version', function (): void {
    expect(phpversion('opengl'))->toBe('0.11.1');
});
