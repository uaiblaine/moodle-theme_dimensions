# Answer the trails of a site whose trails view is off.
s/        if \(!page::trails_enabled\(\)\) \{\n            throw new refusal\(\);/        if (false) {\n            throw new refusal();/;
