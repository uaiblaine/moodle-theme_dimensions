# Keep a price order the server dropped on the state (R11-M2): "Sort by" shows nothing chosen, the order field and the
# address keep it, and every later request asks for it again.
s/const reordered = !append && keepOrder\(response\);/const reordered = false;/;
