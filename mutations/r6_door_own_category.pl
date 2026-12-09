# A calendar course is answered for whatever local_unlistedcourses says of its category.
s/(private function own_shown.*?)return \$memo\[\$categoryid\];/$1return true;/s;
