<?php
/** Étoiles remplies selon la moyenne exacte. Styles en ligne : indépendant du cache CSS. */
if (!function_exists('site_stars')) {
    function site_stars($avg, $class = '')
    {
        $p = max(0, min(100, round((float)$avg * 20, 1)));
        $label = number_format((float)$avg, 1);
        return "<span class='site-stars' role='img' aria-label='Note $label sur 5' style='position:relative;display:inline-block;white-space:nowrap;font-size:16px;line-height:1;letter-spacing:1px;color:#d9d6cc'>★★★★★"
             . "<span class='$class' style='position:absolute;left:0;top:0;width:$p%;overflow:hidden;white-space:nowrap;color:#ffc400;margin:0'>★★★★★</span></span>";
    }
}
