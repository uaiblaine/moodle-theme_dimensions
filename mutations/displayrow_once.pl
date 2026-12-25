# Ask the listeners twice for one layer.
s/(\\core\\di::get\(manager::class\)->dispatch\(\$hook\);)/$1 $1/;
