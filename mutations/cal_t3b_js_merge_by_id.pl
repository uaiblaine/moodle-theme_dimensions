# Merge the answers by position, so a trail of two answers is drawn twice.
s/answer\.trails\.forEach\(\(trail\) => trails\.set\(trail\.key, trails\.get\(trail\.key\) \?\? trail\)\);/answer.trails.forEach((trail) => trails.set(String(trails.size), trail));/;
