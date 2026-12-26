# Ask for the account's state only once the ghost was decided: the answers of an unlisted and a missing course tell them apart.
s/(        self::settle_account\(\);\n)(.*?ghost_url\(\)\);\n        \}\n)/$2$1/s;
