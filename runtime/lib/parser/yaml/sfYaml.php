<?php

/*
 * This file is part of the symfony package.
 * (c) 2004-2006 Fabien Potencier <fabien.potencier@symfony-project.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

/**
 * sfYaml offers convenience methods to load and dump YAML.
 *
 * @package    symfony
 * @subpackage yaml
 * @author     Fabien Potencier <fabien.potencier@symfony-project.com>
 * @version    SVN: $Id: sfYaml.class.php 8988 2008-05-15 20:24:26Z fabien $
 */
class sfYaml
{
  static protected
    $spec = '1.2';

  /**
   * Sets the YAML specification version to use.
   *
   * @param string $version The YAML specification version
   */
  public static function setSpecVersion($version)
  {
    if (!in_array($version, array('1.1', '1.2'))) {
      throw new InvalidArgumentException(sprintf('Version %s of the YAML specifications is not supported', $version));
    }

    self::$spec = $version;
  }

  /**
   * Gets the YAML specification version to use.
   *
   * @return string The YAML specification version
   */
  public static function getSpecVersion()
  {
    return self::$spec;
  }

  /**
   * Loads a YAML file into a PHP array.
   *
   * The file is included, so it may contain PHP code. If it returns an array,
   * that array is returned as is.
   *
   * @param string $filename Path of the YAML file
   * @param string $encoding Encoding of the file content and of the returned strings
   *
   * @return mixed The YAML converted to a PHP value
   *
   * @throws InvalidArgumentException If the YAML is not valid
   */
  public static function parseFile($filename, $encoding = 'UTF-8')
  {
    ob_start();
    $retval = include($filename);
    $content = ob_get_clean();

    // if an array is returned by the config file assume it's in plain php form else in YAML
    if (is_array($retval)) {
      return $retval;
    }

    try {
      return self::doParse($content, $encoding);
    } catch (Exception $e) {
      throw new InvalidArgumentException(sprintf('Unable to parse file "%s": %s', $filename, $e->getMessage()));
    }
  }

  /**
   * Loads a YAML string into a PHP array.
   *
   * @param string $input    A string containing YAML
   * @param string $encoding Encoding of the input and of the returned strings
   *
   * @return mixed The YAML converted to a PHP value
   *
   * @throws InvalidArgumentException If the YAML is not valid
   */
  public static function parse($input, $encoding = 'UTF-8')
  {
    try {
      return self::doParse($input, $encoding);
    } catch (Exception $e) {
      throw new InvalidArgumentException(sprintf('Unable to parse string: %s', $e->getMessage()));
    }
  }

  /**
   * Loads YAML into a PHP array.
   *
   * The load method, when supplied with a YAML stream (string or file),
   * will do its best to convert YAML in a file into a PHP array.
   *
   *  Usage:
   *  <code>
   *   $array = sfYaml::load('config.yml');
   *   print_r($array);
   *  </code>
   *
   * @param string $input    Path of YAML file or string containing YAML
   * @param string $encoding Encoding of the input and of the returned strings
   *
   * @return array The YAML converted to a PHP array
   *
   * @throws InvalidArgumentException If the YAML is not valid
   */
  public static function load($input, $encoding = 'UTF-8')
  {
    if (is_array($input)) {
      return $input;
    }

    // if input is a file, process it
    if (strpos($input, "\n") === false && is_file($input)) {
      return self::parseFile($input, $encoding);
    }

    return self::parse($input, $encoding);
  }

  protected static function doParse($input, $encoding = 'UTF-8')
  {
    require_once dirname(__FILE__).'/sfYamlParser.php';

    $yaml = new sfYamlParser();
    $encoding = strtoupper($encoding);

    if ('UTF-8' === $encoding) {
      return $yaml->parse($input);
    }

    return self::convertEncoding($yaml->parse(mb_convert_encoding($input, 'UTF-8', $encoding)), $encoding);
  }

  /**
   * Converts all the strings of a parsed value, array keys included, from UTF-8 to the given encoding.
   */
  protected static function convertEncoding($value, $encoding)
  {
    if (is_string($value)) {
      return mb_convert_encoding($value, $encoding, 'UTF-8');
    }

    if (!is_array($value)) {
      return $value;
    }

    $result = array();
    foreach ($value as $key => $item) {
      $result[self::convertEncoding($key, $encoding)] = self::convertEncoding($item, $encoding);
    }

    return $result;
  }

  /**
   * Dumps a PHP array to a YAML string.
   *
   * The dump method, when supplied with an array, will do its best
   * to convert the array into friendly YAML.
   *
   * @param array   $array PHP array
   * @param integer $inline The level where you switch to inline YAML
   *
   * @return string A YAML string representing the original PHP array
   */
  public static function dump($array, $inline = 2)
  {
    require_once dirname(__FILE__).'/sfYamlDumper.php';

    $yaml = new sfYamlDumper();

    return $yaml->dump($array, $inline);
  }
}

/**
 * Wraps echo to automatically provide a newline.
 *
 * @param string $string The string to echo with new line
 */
function echoln($string)
{
  echo $string."\n";
}
