# Core's exporter names the room by its course module's id: read as the instance's, it finds another room or none.
s/= \(int\) \(\$instances\[\$cmid\]->instance \?\? 0\);/= \$cmid;/;
