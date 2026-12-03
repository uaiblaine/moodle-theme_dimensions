# Answer a visitor's or the guest's code of a course that is not public: a redirect where an unknown code gets a 404
# tells a stranger which codes name a course.
s/if \(!publicaccess::is_public\(\$courseid\)\) \{/if (false) {/;
