# Name a flavour's dark mode logo as its light logo in the preview and the image report.
s/\x27flavours_look_logodarkmode\x27 => \\theme_boost_union\\util\\settings::get_setting_darkmode_title\(\x27logosetting\x27\),/\x27flavours_look_logodarkmode\x27 => get_string(\x27logo\x27, \x27admin\x27),/;
