# Trust the retired value without looking for its file: the copy of a file that is gone throws and stops the upgrade.
s/if \(\$file && self::is_free/if (\$value && self::is_free/;
