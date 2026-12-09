# The Trilhas view is offered without mod_subcourse.
s/&& \(trail::available\(\) \|\| programs::offered\(\)\)/\&\& (true || programs::offered())/;
