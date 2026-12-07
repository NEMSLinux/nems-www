<?php

  $defaultbgcolor = '040111';
  include_once('/var/www/html/inc/functions.php');

  $conftmp = file('/usr/local/share/nems/nems.conf');
  if (is_array($conftmp) && count($conftmp) > 0) {
    foreach ($conftmp as $line) {
      $tmp = explode('=', $line);
      if (trim($tmp[0]) == 'background') {
        $background = trim($tmp[1]);
      } elseif (trim($tmp[0]) == 'backgroundColor') {
        $backgroundColor = trim($tmp[1]);
      }
    }
  }

  // User has defined their own color
  if (isset($background) && ($background == 7 || $background == 8)) {

    $tmp = explode(',', str_replace(array('hsv(', ')'), array('', ''), $backgroundColor));
    $h = trim($tmp[0]);
    $s = trim($tmp[1]);
    $v = trim($tmp[2]);
    $rgb = hsv2rgb($h, $s, $v);
    $bgcolor = $rgb['html'];

  } else {

    $key = strtotime('today');
    $cachefile = '/tmp/bgcolor-' . $key;
    $result = false;

    if (file_exists($cachefile)) {
      $result = trim((string)file_get_contents($cachefile));
    } else {
      $json_url = 'https://cloud.nemslinux.com/bgcolor/' . $key . '.json';

      // 1. Try cURL if extension is loaded
      if (function_exists('curl_init')) {
        $ch = curl_init($json_url);
        $options = array(
          CURLOPT_RETURNTRANSFER => true,
          CURLOPT_CONNECTTIMEOUT => 3,
          CURLOPT_TIMEOUT => 4,
          CURLOPT_HTTPHEADER     => array('Content-type: application/json'),
        );
        curl_setopt_array($ch, $options);
        $result = curl_exec($ch);
        curl_close($ch);
      } 
      // 2. Fallback to stream context if cURL is unavailable
      elseif (ini_get('allow_url_fopen')) {
        $ctx = stream_context_create(array(
          'http' => array('timeout' => 3),
          'ssl'  => array('verify_peer' => true)
        ));
        $result = @file_get_contents($json_url, false, $ctx);
      }

      // Only cache valid responses to avoid caching 24h outages
      if ($result !== false && !empty($result)) {
        file_put_contents($cachefile, $result);
      }
    }

    $resultobj = !empty($result) ? json_decode($result) : null;
    if (isset($resultobj->$key)) {
      $bgcolor = $resultobj->$key;
    } else {
      $bgcolor = $defaultbgcolor;
    }
  }

  $bgcolorRGB = hex2rgb($bgcolor);
  $bgcolorHSV = rgb2hsv($bgcolorRGB);

  $tmp = explode(',', str_replace(array('hsv(', ')'), array('', ''), $bgcolorHSV));
  $h = intval(trim($tmp[0]));
  $s = intval(trim($tmp[1]));
  $v = intval(trim($tmp[2]));
  $rgb = hsv2rgb($h, $s, $v);
  $vDark = ($v - 40);
  if ($vDark < 1) $vDark = 1;
  $bgcolorDarkRGB = hsv2rgb($h, $s, $vDark);
  $bgcolorDark = $bgcolorDarkRGB['html'];

?>
