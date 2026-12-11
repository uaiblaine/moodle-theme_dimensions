# The convenient answer: the decoded configuration whole, every key and secret in it, past the type's checks.
s/        return \$terms;/        return \$terms + \$data;/;
