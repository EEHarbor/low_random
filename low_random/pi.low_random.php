<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Low Random Plugin class
 *
 * @package        low_random
 * @author         Lodewijk Schutte <hi@gotolow.com>
 * @link           http://gotolow.com/addons/low-nice-date
 * @license        http://creativecommons.org/licenses/by-sa/3.0/
 */
include_once "addon.setup.php";
use Low\Random\FluxCapacitor\Base\Pi;

class Low_random extends Pi
{
    // --------------------------------------------------------------------
    // PROPERTIES
    // --------------------------------------------------------------------

    /**
     * Set of items to choose from
     *
     * @var array
     */
    private $set = array();

    // --------------------------------------------------------------------
    // METHODS
    // --------------------------------------------------------------------

    /**
     * Randomize given items, pipe delimited
     *
     * @param   string  $str
     * @return  string
     */
    public function item()
    {
        $this->set = explode('|', ee()->TMPL->fetch_param('items'));

        return $this->_random_item_from_set();
    }

    // --------------------------------------------------------------------

    /**
     * Randomize tagdata
     *
     * @since   2.1
     * @param   string  $str
     * @return  string
     */
    public function items()
    {
        // get tagdata
        $str = ee()->TMPL->tagdata;

        // trim if necessary
        if (ee()->TMPL->fetch_param('trim', 'yes') != 'no') {
            $str = trim($str);
        }

        // get separator
        $sep = ee()->TMPL->fetch_param('separator', "\n");

        // create array from tagdata
        $this->set = $sep === '' ? array() : explode($sep, $str);

        return $this->_random_item_from_set();
    }

    // --------------------------------------------------------------------

    /**
     * Randomize the given letter range
     *
     * @return  string
     */
    public function letter()
    {
        return $this->_range('a', 'z');
    }

    /**
     * Random number between 2 values
     */
    public function number()
    {
        return $this->_range(0, 9);
    }

    /**
     * Random item from range set
     */
    private function _range($from = '', $to = '')
    {
        // Get params with given defaults
        $from = ee()->TMPL->fetch_param('from', $from);
        $to = ee()->TMPL->fetch_param('to', $to);

        // fill set
        $this->set = $this->_range_values($from, $to);

        return $this->_random_item_from_set();
    }

    /**
     * The values from one item to another, with the same answers on every PHP version
     *
     * PHP 8.3 changed range() for a letter with a number, and logs a message for
     * an empty or longer text. Before, one number made the whole range numeric, an
     * empty item counted as 0, and two texts used their first characters. With one
     * end left at its whole-number default, the other was made a whole number too.
     *
     * @access     private
     * @param      string
     * @param      string
     * @return     array
     */
    private function _range_values($from, $to)
    {
        if ($from === '' || $to === '' || is_int($from) || is_int($to)) {
            return range((int) $from, (int) $to);
        }

        if (! is_numeric($from) && ! is_numeric($to)) {
            return array_map('chr', range(ord($from[0]), ord($to[0])));
        }

        $from = is_numeric($from) ? $from + 0 : (int) $from;
        $to   = is_numeric($to) ? $to + 0 : (int) $to;

        // Less than one step apart: nothing to list
        if ($from != $to && abs($to - $from) < 1) {
            return array();
        }

        return range($from, $to);
    }

    // --------------------------------------------------------------------

    /**
     * Get random file from file system
     *
     * @param   string  $folder
     * @param   string  $filter
     * @return  string
     */
    public function file()
    {
        $folder = ee()->TMPL->fetch_param('folder');
        $filter = ee()->TMPL->fetch_param('filter');

        // Convert filter to array
        $filters = strlen($filter) ? explode('|', $filter) : array();

        // is folder a number?
        if (is_numeric($folder)) {
            $bob = ee('Model')
                ->get('File')
                ->with('UploadDestination')
                ->filter('UploadDestination.id', $folder);

            foreach ($filters as $needle) {
                $bob->filter('file_name', 'LIKE', '%' . $needle . '%');
            }

            foreach ($bob->all() as $file) {
                $this->set[] = rtrim($file->UploadDestination->url, '/') . '/' . $file->file_name;
            }
        } elseif (is_dir($folder)) {
            ee()->load->helper('file');
            $this->set = $files = get_filenames($folder);

            if ($filters) {
                $this->filter($filters);
            }
        }

        return $this->_random_item_from_set();
    }

    // --------------------------------------------------------------------

    /**
     * Filter the array of items based on the absence of filters
     *
     * @param   string  $folder
     * @return  string
     */
    private function filter(array $filters)
    {
        foreach ($this->set as $i => $val) {
            foreach ($filters as $needle) {
                if (strpos($val, $needle) === false) {
                    unset($this->set[$i]);

                    continue;
                }
            }
        }

        $this->set = array_values($this->set);
    }

    // --------------------------------------------------------------------

    /**
     * Random item from set (array)
     *
     * @return  string
     */
    private function _random_item_from_set()
    {
        ee()->TMPL->log_item('Low Random: getting random item from:<br>' . implode('<br>', $this->set));

        return $this->set ? (string) $this->set[array_rand($this->set)] : '';
    }

    // --------------------------------------------------------------------
}
// END CLASS

/* End of file pi.low_random.php */
