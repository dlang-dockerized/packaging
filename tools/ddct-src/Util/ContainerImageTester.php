<?php

declare(strict_types=1);

namespace DlangDockerized\Ddct\Util;

use DlangDockerized\Ddct\Datatype\ContainerImage;
use Exception;

final class ContainerImageTester
{
    private const SRC_HELLOWORLD = 'import std.stdio; void main() { writeln("Hello world!"); }';
    private const SRC_RNG = 'import std.stdio; import std.random; void main() { writeln(unpredictableSeed()); }';

    public function __construct(
        private readonly ContainerEngine $containerEngine,
    ) {
    }

    /**
     * @param string[] $dFlags
     */
    private function runTest(ContainerImage $image, string $label, string $sourceCode, array $dFlags): void
    {
        $imageName = (string)$image;

        if (!$image->hasFullName()) {
            throw new Exception('Container image found but has no full name.');
        }


        $sourceCode = escapeshellarg($sourceCode);
        $dFlags = implode(' ', array_map('escapeshellarg', $dFlags));
        $script = "mkdir /ddct-test && cd /ddct-test\n"
            . "echo {$sourceCode} > test.d\n"
            . "rdmd {$dFlags} test.d > /dev/null\n";

        writeln('--> Running test `', $label, '`.');
        $this->containerEngine->runContainerPassthru($imageName, 'sh', '-uec', $script);
    }

    public function testImage(ContainerImage $image): void
    {
        $imageName = (string)$image;
        writeln('Testing container image `', $imageName, '`.');

        $this->runTest($image, 'Hello World', self::SRC_HELLOWORLD, []);
        $this->runTest($image, 'Hello World (optimized)', self::SRC_HELLOWORLD, ['-O']);
        $this->runTest($image, 'RNG', self::SRC_RNG, []);
        $this->runTest($image, 'RNG (debug info, optimized)', self::SRC_RNG, ['-g', '-O']);
    }
}
