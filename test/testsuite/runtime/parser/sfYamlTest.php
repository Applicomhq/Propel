<?php

/**
 * This file is part of the Propel package.
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * @license    MIT License
 */

require_once dirname(__FILE__) . '/../../../../runtime/lib/parser/yaml/sfYaml.php';

/**
 * Test for the sfYaml entry points, which must stay compatible with the ones
 * symfony 1.5.27+ calls: this class takes the place of the symfony one.
 *
 * @package    runtime.parser
 */
class sfYamlTest extends \PHPUnit\Framework\TestCase
{
    private $files = array();

    protected function tearDown(): void
    {
        array_map('unlink', $this->files);
    }

    private function createFile($content)
    {
        $this->files[] = $file = tempnam(sys_get_temp_dir(), 'sfyaml');
        file_put_contents($file, $content);

        return $file;
    }

    public function testParseFile()
    {
        $file = $this->createFile("a: 1\nb: { c: false, d: ~ }\n");

        $expected = array('a' => 1, 'b' => array('c' => false, 'd' => null));
        $this->assertSame($expected, sfYaml::parseFile($file));
        $this->assertSame($expected, sfYaml::load($file));
    }

    public function testParseFileEvaluatesPhp()
    {
        $this->assertSame(array('a' => 3), sfYaml::parseFile($this->createFile("a: <?php echo 1 + 2 ?>\n")));
        $this->assertSame(array('a' => 'x'), sfYaml::parseFile($this->createFile("<?php return array('a' => 'x');")));
    }

    public function testParseEmptyFile()
    {
        $this->assertNull(sfYaml::parseFile($this->createFile('')));
    }

    public function testParseFileReportsTheFileName()
    {
        $file = $this->createFile("a: [1\n");

        $this->expectException('InvalidArgumentException');
        $this->expectExceptionMessage('Unable to parse file "' . $file . '"');
        sfYaml::parseFile($file);
    }

    public function testParse()
    {
        $this->assertSame(array('a' => array(1, 2)), sfYaml::parse("a: [1, 2]\n"));
        $this->assertSame(array('a' => array(1, 2)), sfYaml::load("a: [1, 2]\n"));
    }

    public function testParseReportsInvalidString()
    {
        $this->expectException('InvalidArgumentException');
        $this->expectExceptionMessage('Unable to parse string');
        sfYaml::parse("a: [1\n");
    }

    public function testEncoding()
    {
        $latin1 = "citt\xe0: [perch\xe9, 1, true]\n";
        $expected = array("citt\xe0" => array("perch\xe9", 1, true));

        $this->assertSame($expected, sfYaml::parse($latin1, 'iso-8859-1'));
        $this->assertSame($expected, sfYaml::parseFile($this->createFile($latin1), 'ISO-8859-1'));
        $this->assertSame(array('città' => 'perché'), sfYaml::parse("città: perché\n"));
    }
}
