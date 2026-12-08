# The range service answers with the Guide's scope only for a Guide request: every request a Guide one would add the
# holder's courses to the month, the week, the day and the blocks' range calls.
s/        if \(\$params\['guide'\] && page::guide_offered\(\)\) \{\n            \$scope = scope::for_guide\(/        if (true) {\n            \$scope = scope::for_guide(/;
