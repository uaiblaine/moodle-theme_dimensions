# Delete the shared fallback sheet on a stale restore: a sheet another process compiled is thrown away.
s/^            (\$files\[\] = .*)$/        }\n        {\n            $1/m;
