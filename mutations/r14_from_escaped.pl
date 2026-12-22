# Read an escaped role name as an unescaped one.
s/plaintext::from_escaped\(role_get_name/plaintext::from_formatted(role_get_name/;
