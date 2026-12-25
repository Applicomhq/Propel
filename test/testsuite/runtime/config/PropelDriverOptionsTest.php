<?php

/**
 * This file is part of the Propel package.
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * @license    MIT License
 */

/**
 * Test for the PDO options and attributes read from the configuration.
 *
 * @package    runtime.config
 */
class PropelDriverOptionsTest extends \PHPUnit\Framework\TestCase
{
    private function process($source)
    {
        $result = array();
        $method = new ReflectionMethod('Propel', 'processDriverOptions');
        if (PHP_VERSION_ID < 80100) {
            $method->setAccessible(true);
        }
        $method->invokeArgs(null, array($source, &$result));

        return $result;
    }

    public function testArrayAndScalarFormsAreEquivalent()
    {
        foreach (array(true, false, 5) as $value) {
            $this->assertSame(array(PDO::ATTR_PERSISTENT => $value), $this->process(array('ATTR_PERSISTENT' => array('value' => $value))));
            $this->assertSame(array(PDO::ATTR_PERSISTENT => $value), $this->process(array('ATTR_PERSISTENT' => $value)));
        }
    }

    public function testConstantNamesAreResolved()
    {
        $expected = array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION);

        $this->assertSame($expected, $this->process(array('PDO::ATTR_ERRMODE' => array('value' => 'PDO::ERRMODE_EXCEPTION'))));
        $this->assertSame($expected, $this->process(array('PDO::ATTR_ERRMODE' => 'PDO::ERRMODE_EXCEPTION')));
    }

    public function testUnknownConstantIsRejected()
    {
        $this->expectException('PropelException');
        $this->process(array('ATTR_PERSISTENT' => 'PDO::DOES_NOT_EXIST'));
    }
}
