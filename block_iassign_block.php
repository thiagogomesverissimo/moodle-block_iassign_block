<?php

/**
 * Block iLM manager - It depends on the activity modulo iAssign (/mod/iassign/ilm_manager.php)
 * 
 * Release Notes:
 * - v 1.2 2017/04/28
 *  + New layout using 'rendere.php'
 *  + Now presents the last access basic information (time, filename, author)
 * - v 1.1 2013/11/01
 *  + Fix bug in access when the iassign module not install.
 * 
 * @author Patricia Alves Rodrigues
 * @author LeÃ´nidas O. BrandÃ£o
 * @author Luciano Oliveira Borges
 * @version v 1.1 2013/11/01
 * @package iassign_block
 * @since 2012/01/10
 * @copyright iMatica (<a href="http://www.matematica.br">iMath</a>) - Computer Science Dep. of IME-USP (Brazil)
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @see block_base
 * @see /mod/iassign/ilm_manager.php
 */

defined('MOODLE_INTERNAL') || die();


class block_iassign_block extends block_base {


  // Use {@link block_recent_activity::get_timestart()} to access
  // @var int stores the time since when we want to show recent activity
  protected $timestart = null;

  /// Initialize funcion of class.
  function init () {
    $this->title = get_string('blocktitle', 'block_iassign_block');
    $this->blockname = get_string('pluginname', 'block_iassign_block');
    }

  /// Overwrite specialization function (Inheritance).
  function specialization () {
    }

  /// Function for allow applicable formats.
  //  @return array Return an array with the formats.
  function applicable_formats () {
    return array('all' => true);
    }


  /// Function for allow multiple instances.
  //  @return boolean Return false for multple instances.
  function instance_allow_multiple () {
    return false;
    }

 
  /// Get information about the last access to the local iAssign repository
  //  @return array(int time, string author, string filename)
  static function get_lastFileAccess () {
    global $CFG, $COURSE;
    $context = context_course::instance($COURSE->id); // in './lib/accesslib.php' : class context_course extends context
    $dir_base = '/';
    $fs = get_file_storage();

    $files_course = $fs->get_directory_files($context->id, 'mod_iassign', 'activity', 0, $dir_base, false, true, 'filename');
    $lastaccess = 0;
    $lsauthor = "";
    $lsfilename = "";
    if ($files_course) {
       foreach ($files_course as $file_item) {
         // $file_source = $file_item->get_source(); // {s:6:"source";s:106:"Leônidas de Oliveira Brandão Arquivos privados: exerc_igeom/exerc_soma_angulos_internos_triangulo_v2.geo";}
         $filename = $file_item->get_filename(); // *_files.filename = "exerc_soma_angulos_internos_triangulo_v2.geo"
         // timecreated timemodified
         $file_timecreated = $file_item->get_timecreated();
         $file_timemodified = $file_item->get_timemodified();
         // $file_id = $file_item->get_id(); // *_files.id = 140085
         // $license = $file_item->get_license(); // *_files.license = "allrightsreserved"
         $author = $file_item->get_author(); // *_files.author = "..."
         //D  echo "author=" . $author . ", license=" . $license . ", file_id=$file_id, " . userdate($file_timecreated). " " . userdate($file_timemodified). "<br/>";
         if ($file_timemodified) {
 	 if ($file_timemodified>$lastaccess) {
              $lastaccess = $file_timemodified;
              $lsauthor = $file_item->get_author(); // *_files.author = "..."
              $lsfilename = $file_item->get_filename(); // *_files.filename = "exerc_soma_angulos_internos_triangulo_v2.geo"
              }
            }
         else
         if ($file_timecreated) {
 	 if ($file_timecreated>$lastaccess) {
              $lastaccess = $file_timecreated;
              $lsauthor = $file_item->get_author(); // *_files.author = "..."
              $lsfilename = $file_item->get_filename(); // *_files.filename = "exerc_soma_angulos_internos_triangulo_v2.geo"
              }
            }
         } // foreach ($files_course as $file_item)
       if ($lastaccess>0) {
         return array($lastaccess, $lsfilename, $lsauthor);
         // return new array("lastaccess" => $lastaccess, "filename" => $lsfilename, "author" => $lsauthor);
         }
       }

     return null;
     } // static function get_lastFileAccess()


  /// Function to present the last activity in iRepository for this user
  //  @return int
  protected function get_timestart () {
    global $USER;
    if ($this->timestart === null) {
      $this->timestart = round(time() - COURSE_MAX_RECENT_PERIOD, -2); // better db caching for guests - 100 seconds
      if (!isguestuser()) { // /lib/accesslib.php : function isguestuser($user = null): if it is not a guest
        if (!empty($USER->lastcourseaccess[$this->page->course->id])) {
           if ($USER->lastcourseaccess[$this->page->course->id] > $this->timestart) {
             $this->timestart = $USER->lastcourseaccess[$this->page->course->id];
             }
           }
        }
      }
    return $this->timestart;
    }


    public function last_accessHTML ($iassign_block, $course, $timestart) { // iassign_block
      // 'irepository' = 'iRepository: interactive activities from iAssign'
      $output = html_writer::tag('div', get_string('irepository', 'block_iassign_block'));
      $array_lastaccess = block_iassign_block::get_lastFileAccess();
      if (!is_array($array_lastaccess)) { // moodle.php: 'nothingnew' = 'No recent activity'
        $output .= html_writer::tag('p', get_string('nothingnew'), array('class' => 'message')); // "No recent activity"
        }
      else {
        // ./lib/moodlelib.php : function userdate($date, $format = '', $timezone = 99, $fixday = true, $fixhour = true)
	$message = get_string('lastaccess') . ': ' . userdate($array_lastaccess[0]) . ' (' . $array_lastaccess[1] . ' - '. $array_lastaccess[2] . ')';
        // moodle.php: 'Last access: '
        $output .= html_writer::tag('p', $message, array('class' => 'message')); // "No recent activity"
        }
      return $output;
      }


  /// Function for return the content the block in page.
  //  @return stdClass|NULL Return content or null.
  function get_content () {
    global $USER, $CFG, $COURSE, $PAGE, $OUTPUT;

    if ($this->content !== NULL) {
      return $this->content;
      }
    if (empty($this->instance)) {
      return null;
      }

    // ./theme/aardvark/style/blockicons.css : .block_recent_activity .header .title h2 { background-color: #2980B9;background-color: #2980B9; color:#fff; }
    // ./lib/classes/plugin_manager.php : 
    // ./lib/classes/event/recent_activity_viewed.php : public static function standard_plugins_list($type)

    if (isloggedin() && !isguestuser()) {   // Show the block
      $this->content = new stdClass();

      //leo inicio
      //D $this->content->footer = ''; //leo
      //D $this->content->items[] = html_writer::tag('a', 'Menu Option 1', array('href' => 'some_file.php'));
      //D $this->content->icons[] = html_writer::empty_tag('img', array('src' => 'pix/icon.gif', 'class' => 'icon'));

      $timestart = $this->get_timestart();

      // Here: get information about previous files in iRepository in this course
      $this->content->text = $this->last_accessHTML($this, $this->page->course, $timestart);

      // ./lib/yui/build/moodle-core-dock/moodle-core-dock.js : dock_to_block - undockAllIconUrl: t/dock_to_block_rtl / show: function():

      if ($PAGE->pagelayout != 'frontpage') {
        if (has_capability('mod/iassign:editiassign', $this->context)) {//
          $code_javascript = "
  <script type='text/javascript'>
    //<![CDATA[
    function alert_iassign () {
      alert('" . get_string('alert_iassign', 'block_iassign_block') . "');
      }
    //]]>
  </script>\n";
          $this->content->text .= $code_javascript;

          if (!file_exists($CFG->dirroot . '/mod/iassign/version.php')) {
            $options = array('id' => $COURSE->id);
            $url = "#";
            $confirmaction = new component_action('click', 'alert_iassign', array());
            }
          else {
            $options = array('id' => $COURSE->id, 'from' => 'block', 'returnurl' => $PAGE->url->out());
            $url = "$CFG->wwwroot/mod/iassign/ilm_manager.php";
            $confirmaction = '';
            }
          $button = new single_button(new moodle_url($url, $options), get_string('new_edit', 'block_iassign_block'), 'GET');
          if (!empty($confirmaction)) {
            $button->add_action($confirmaction);
            }

          $this->content->text .= '<CENTER>' . $OUTPUT->render($button) . '</CENTER>';
          }
        return $this->content;
        } // if ($PAGE->pagelayout != 'frontpage')
      } // if (isloggedin() && !isguestuser())
    } // function get_content()

  } // class block_iassign_block extends block_base
