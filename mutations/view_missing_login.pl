# Leave a missing course to core for a visitor sent to the login page: the data error then tells it from an existing one.
s/return \$found \? null : self::ANSWER_LOGIN;/return null;/;
