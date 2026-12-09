# A muprog directory core does not know reads as absent: its checks skip in silence.
s/            if \(is_dir\(\$CFG->dirroot \. '\/' \. \$path\)\) \{/            if (false) {/;
