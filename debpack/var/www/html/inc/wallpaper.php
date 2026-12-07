<?php
  /*
    5 = default, server room
    6 = cloud daily image
    7 = color picker
    8 = user uploaded
  */
  if (file_exists('/var/www/html/inc/functions.php')) {
    include_once('/var/www/html/inc/functions.php');
  }
  if (file_exists('/usr/local/bin/nems-info')) {
    $nemsver = shell_exec('/usr/local/bin/nems-info nemsver');
  }

  // defaults
  $backgroundBlur=1; // 1 = disabled, 2 = slight, 3 = medium, 4 = heavy
  if (!isset($background)) $background=5;
  // only allow >= NEMS 1.5 to change these defaults
  if (isset($nemsver) && $nemsver >= 1.5) {
    $background=6;
    $conftmp = file('/usr/local/share/nems/nems.conf');
    if (is_array($conftmp) && count($conftmp) > 0) {
      foreach ($conftmp as $line) {
        $tmp = explode('=',$line);
        if (trim($tmp[0]) == 'background') {
          $background=trim($tmp[1]);
        } elseif (trim($tmp[0]) == 'backgroundBlur') {
          $backgroundBlur=trim($tmp[1]);
        } elseif (trim($tmp[0]) == 'backgroundColor') {
          $backgroundColor=trim($tmp[1]);
        } elseif (trim($tmp[0]) == 'backgroundImage') {
          $backgroundImage=trim($tmp[1]);
        }
      }
    }
  }

  // default image within nems-www
  if ($whitelabel->enabled == 1) {
    $defaultimg = '/img/whitelabel.php?f=background';
    $background = 5; // load this by default, overriding user settings
  } else {
    $defaultimg = '/img/wallpaper/server_room_dark.jpg';
  }

  // default background color
  $defaultbgcolor = '040111';

  // Set the default background element to replace
  if (!isset($backgroundElem)) $backgroundElem = 'body';

  switch ($background) {

    case 8:
      $tmp=explode(',',str_replace(array('hsv(',')'),array('',''),$backgroundColor));
      $h = trim($tmp[0]);
      $s = trim($tmp[1]);
      $v = trim($tmp[2]);
      $rgb=hsv2rgb($h,$s,$v);
      $vDark = ($v-40);
      if ($vDark < 1) $vDark = 1;
      $rgbDark=hsv2rgb($h,$s,$vDark);
      $bgcolor = $rgb['html'];
      $bgimg = '/userfiles/' . $backgroundImage;
      $output = "<script>jQuery(document).ready(function() {
        $('" . $backgroundElem . "').css('background-image', 'none');
        $('" . $backgroundElem . "').backstretch([
            '" . $bgimg . "',
          ], {duration: 10000, transition: 'fade', fade: 1200, transitionDuration: 1200});
        });</script>";
      break;

    case 7:
      $tmp=explode(',',str_replace(array('hsv(',')'),array('',''),$backgroundColor));
      $h = trim($tmp[0]);
      $s = trim($tmp[1]);
      $v = trim($tmp[2]);
      $rgb=hsv2rgb($h,$s,$v);
      $vDark = (intval($v)-40);
      if ($vDark < 1) $vDark = 1;
      $rgbDark=hsv2rgb($h,$s,$vDark);
      $output = "
        <style>$backgroundElem { background-image: radial-gradient(#" . $rgb['html'] . ",#" . $rgbDark['html'] . ") !important; }</style>
        <script>
          if (window.jQuery && jQuery.fn.backstretch) {
            try { $('" . $backgroundElem . "').backstretch('destroy'); } catch(e){}
            $('.backstretch').fadeOut(800, function() { $(this).remove(); });
          }
        </script>
      ";
      $bgcolor = $rgb['html'];
      break;

    case 9:
      $key = strtotime('today');
      // caches the response each day
      $cachefile = '/tmp/bgcolor-' . $key;
      if (file_exists($cachefile)) {
        $result = trim(file_get_contents($cachefile));
      } else {
        $json_url = 'https://cloud.nemslinux.com/bgcolor/' . $key . '.json';
        $ch = curl_init( $json_url );
        $options = array(
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_HTTPHEADER => array('Content-type: application/json') ,
        );
        curl_setopt_array( $ch, $options );
        $result = curl_exec($ch);
        file_put_contents($cachefile,$result);
      }
      $resultobj = json_decode($result);
      if (isset($resultobj->$key)) {
        $bgcolor = $resultobj->$key;
      } else {
        $bgcolor = $defaultbgcolor;
      }

      list($r, $g, $b) = sscanf($bgcolor, "%02x%02x%02x");
      $hexMain = sprintf('%02X%02X%02X', $r, $g, $b);
      // Darken RGB by 40% for the radial outer edge without requiring missing HSV vars
      $rDark = max(0, (int)round($r * 0.6));
      $gDark = max(0, (int)round($g * 0.6));
      $bDark = max(0, (int)round($b * 0.6));
      $hexDark = sprintf('%02X%02X%02X', $rDark, $gDark, $bDark);

      $output = "
        <style>$backgroundElem { background-image: radial-gradient(#" . $hexMain . ",#" . $hexDark . ") !important; }</style>
        <script>
          if (window.jQuery && jQuery.fn.backstretch) {
            try { $('" . $backgroundElem . "').backstretch('destroy'); } catch(e){}
            $('.backstretch').fadeOut(800, function() { $(this).remove(); });
          }
        </script>
      ";
      break;

    case 6:
      $key = strtotime('today');
      // caches the response each day
      $cachefile = '/tmp/wallpaper-' . $key;
      if (file_exists($cachefile)) {
        $result = trim(file_get_contents($cachefile));
      } else {
        $json_url = 'https://cloud.nemslinux.com/wallpaper/' . $key . '.json';
        $ch = curl_init( $json_url );
        $options = array(
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_HTTPHEADER => array('Content-type: application/json') ,
        );
        curl_setopt_array( $ch, $options );
        $result = curl_exec($ch);
        file_put_contents($cachefile,$result);
      }
      $resultobj = json_decode($result);
      if (isset($resultobj->$key)) {
        $img = $resultobj->$key;
      } else {
        $img = $defaultimg;
      }

      $output = "<script>jQuery(document).ready(function() {
        $('" . $backgroundElem . "').css('background-image', 'none');
        $('" . $backgroundElem . "').backstretch([
            '" . $img . "',
          ], {duration: 10000, transition: 'fade', fade: 1200, transitionDuration: 1200});
        });</script>";
      break;

    case 5:
    default:
      $output = "<script>jQuery(document).ready(function() {
        $('" . $backgroundElem . "').css('background-image', 'none');
        $('" . $backgroundElem . "').backstretch([
            '" . $defaultimg . "',
          ], {duration: 10000, transition: 'fade', fade: 1200, transitionDuration: 1200});
        });</script>";

  }

  echo $output;
  if ($backgroundBlur > 1) {
    switch ($backgroundBlur) {
      case 4:
        $bluramt = 80;
        break;

      case 3:
        $bluramt = 15;
        break;

      case 2:
      default:
        $bluramt = 5;
    }
    echo "<style>div.backstretch { -webkit-filter: blur(" . $bluramt . "px); -moz-filter: blur(" . $bluramt . "px); -o-filter: blur(" . $bluramt . "px); -ms-filter: blur(" . $bluramt . "px); filter: blur(" . $bluramt . "px); margin: -" . ($bluramt*3) . "px; }</style>";
  }
  if ($backgroundElem == 'body') {
    echo "<style>
      .backstretch:after {
        content: '\A';
        position: absolute;
        width: 100%; 
        height:100%;
        top:0;
        left:0;
        background:rgba(0,0,0,0.7);
        opacity: 1;
        transition: all 0.5s;
        -webkit-transition: all 0.5s;
        -moz-transition: all 0.5s;
        /*background: radial-gradient(circle, transparent 20%, black 170%);*/
        box-shadow: inset 0px 0px 600px black;
      }
    </style>";
  } else {
    // just a vignette, but don't darken the overall image (Unify will do that)
    echo "<style>
      .backstretch:after {
        content: '';
        position: absolute;
        width: 100%; 
        height:100%;
        top:0;
        left:0;
        transition: all 0.5s;
        -webkit-transition: all 0.5s;
        -moz-transition: all 0.5s;
        background: radial-gradient(circle, transparent 20%, black 100%);
        /*box-shadow: inset 0px 0px 600px black;*/
      }
    </style>";
  }

?>
