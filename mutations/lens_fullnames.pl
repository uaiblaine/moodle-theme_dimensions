# A host's name takes the form moodle/site:viewfullnames allows: without it the full form goes to everybody.
s/            \$rows\[\] = \['id' => \(int\) \$userid, 'name' => fullname\(\$host\['person'\], \$whole\)\];/            \$rows[] = ['id' => (int) \$userid, 'name' => fullname(\$host['person'], true)];/;
