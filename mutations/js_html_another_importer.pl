# Write the server's HTML from another module.
s/\n(import )/\nimport {Html} from '..\/html';\n$1/;
