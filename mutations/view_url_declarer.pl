# Only core's get_view_url() is built by the theme: without the check a format declaring its own is built as core's.
s/return in_array\(\$declarer, self::CORE_VIEW_URL, true\);/return true;/;
