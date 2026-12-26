# Hold the download for the filters alone: the file has the stored columns, the list the ones just chosen.
s/        setUnstored\(true\);/        setUnstored(key === FILTERS);/;
