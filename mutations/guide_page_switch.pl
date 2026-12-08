# The page builds the Guide's scope for the Guide's first paint alone: every view's would add the holder's courses.
s/self::scope_for\(state::for_request\(\), \$view === self::VIEW_GUIDE \? \$window : null\)/self::scope_for(state::for_request(), \$window)/;
