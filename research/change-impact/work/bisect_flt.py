import re
def flt(names): return '/::('+'|'.join(sorted({re.escape(re.sub(r' with data set.*','',n)).replace('/','\\/') for n in names}))+')( with data set.*)?$/'
