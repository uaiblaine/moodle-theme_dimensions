# Keep an opacity over 1, which mix() throws on.
s/\@if alpha\(\$value\) > 1/\@if false/;
