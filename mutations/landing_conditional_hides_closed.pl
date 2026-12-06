# Keep the closed sentence beside the prerequisite.
s/(\x27showclosed\x27 => \$state === resolution::STATE_CLOSED) && \$prerequisite === null/$1/;
