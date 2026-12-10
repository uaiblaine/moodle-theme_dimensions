#!/usr/bin/env bash
# Theme Dimensions - bring the copies of core and Boost Union code back to parity with today's upstream.
#
# Every copy keeps a snapshot of the upstream it was last re-diffed against (classes/local/upstream.php). This
# script reads today's upstream from a stack (scripts/upstream.php, run inside it) and, for each snapshot that
# changed:
#   - a template copy: applies the upstream change to the copy with `git merge-file` (a three-way merge whose
#     base is the snapshot), then refreshes the snapshot. Conflicts are left in the copy with markers.
#   - a method copy: prints the upstream diff, to apply by hand, then refreshes the snapshot.
#   - a tool_muprog entry (upstream::MUPROG, listed only where the stack has tool_muprog): it is no copy, so nothing is
#     merged; prints muprog's diff and the theme files to re-read against it, then refreshes the snapshot.
#   - a copy or muprog entry with no snapshot yet: writes the snapshot only; check that the theme really tracks it.
# With --check it changes nothing and prints the upstream diffs (muprog's included).
#
# Usage: scripts/upstream-merge.sh [--check] [stack]   (default stack m503; it must mount this checkout)
# Exit status: 0 when nothing is left to do by hand, 1 otherwise.
set -euo pipefail

check=0
if [[ "${1:-}" == "--check" ]]; then
    check=1
    shift
fi
stack="${1:-m503}"
if [[ ! "$stack" =~ ^[A-Za-z0-9][A-Za-z0-9_.-]*$ ]]; then
    echo "not a stack name: $stack" >&2
    exit 2
fi
container="${stack}-webserver-1"
root="$(cd "$(dirname "$0")/.." && pwd)"
local_dir="$(mktemp -d)"
remote=""
# shellcheck disable=SC2329 # Invoked by the EXIT trap.
cleanup() {
    rm -rf -- "$local_dir"
    if [[ -n "$remote" ]]; then
        docker exec "$container" rm -rf -- "$remote" || true
    fi
}
trap cleanup EXIT
remote="$(docker exec "$container" mktemp -d)"

# A path the list names must stay inside the checkout: relative, no option-like start, no parent step.
safe_path() {
    [[ -n "$1" && "$1" != /* && "$1" != -* && "/$1/" != */../* ]]
}

docker exec "$container" php /var/www/html/public/theme/dimensions/scripts/upstream.php --export="$remote" \
    > "$local_dir/list"
docker cp -q "$container:$remote/." "$local_dir/upstream"

todo=0
while IFS=$'\t' read -r snapshot copy source kind reread; do
    if ! safe_path "$snapshot" || ! safe_path "$copy" || [[ "$kind" != "copy" && "$kind" != "muprog" ]]; then
        echo "refusing entry: $snapshot $copy $kind" >&2
        exit 2
    fi
    new="$local_dir/upstream/$snapshot"
    old="$root/$snapshot"
    if [[ -f "$old" ]] && cmp -s "$old" "$new"; then
        continue
    fi
    if [[ ! -f "$old" ]]; then
        echo "new snapshot: $snapshot (upstream $source) - check that $copy tracks it"
        if [[ "$check" -eq 0 ]]; then
            mkdir -p -- "$(dirname -- "$old")"
            cp -- "$new" "$old"
        fi
        todo=1
        continue
    fi
    if [[ "$kind" == "muprog" ]]; then
        echo "tool_muprog changed: $source - re-read $reread"
        diff -u --label "snapshot" --label "today" "$old" "$new" || true
        if [[ "$check" -eq 0 ]]; then
            cp -- "$new" "$old"
            echo "  snapshot refreshed: $snapshot (nothing merged: commit it with the theme's change, if any)"
        fi
        todo=1
        continue
    fi
    echo "upstream changed: $copy (upstream $source)"
    if [[ "$check" -eq 1 ]]; then
        diff -u --label "snapshot" --label "today" "$old" "$new" || true
        todo=1
        continue
    fi
    if [[ "$copy" == *.mustache ]]; then
        conflicts=0
        git merge-file -L "$copy" -L "snapshot" -L "today" "$root/$copy" "$old" "$new" || conflicts=$?
        if [[ "$conflicts" -ne 0 ]]; then
            echo "  $conflicts conflict(s) left in $copy"
            todo=1
        else
            echo "  merged cleanly into $copy"
        fi
    else
        diff -u --label "snapshot" --label "today" "$old" "$new" || true
        echo "  apply this to the method in $copy by hand"
        todo=1
    fi
    cp -- "$new" "$old"
done < "$local_dir/list"

exit "$todo"
