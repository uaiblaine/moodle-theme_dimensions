# Put the Look before the row.
s/\$display\[\] = self::subview_row\(self::VIEW_LOOK, ([^;]*)\);/array_unshift(\$display, self::subview_row(self::VIEW_LOOK, $1));/;
