# The default list keeps the theme's parameter when the address already names it.
s/\$inprogress->remove_params\(learnerlist::PARAM\);/\$inprogress->remove_params('zzunused');/;
