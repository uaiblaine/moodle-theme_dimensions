# Hand display::many() no course records, so past core's ten cached modinfos each trail reads its course again.
s/display::many\(\$structures, \$courses, \$root\)/display::many(\$structures, [], \$root)/;
