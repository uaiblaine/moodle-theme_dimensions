# Key the shared badge address by the content alone, so a second reader in the same process is handed an address
# minted from a course only the first reader may see.
s/\$key = \(int\) \(\$USER->id \?\? 0\) \. '_' \. \$file->get_contenthash\(\);/\$key = \$file->get_contenthash();/;
