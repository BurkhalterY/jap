<?php defined('BASEPATH') OR exit('No direct script access allowed');

if ( ! function_exists('html_with_br'))
{
	/**
	 * Escape a value for HTML output, keeping only <br> line breaks
	 * (used by the kanas column, which separates readings with <br>).
	 *
	 * @param	string	$str
	 * @return	string
	 */
	function html_with_br($str)
	{
		return preg_replace('#&lt;br\s*/?&gt;#i', '<br>', html_escape((string) $str));
	}
}
