# Read any number of channels.
s/\(\?:,\{\$number\}\)\{[23]\}/(?:,{\$number}){2,3}/g;
