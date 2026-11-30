"""Synthetic HTTP boundaries for owner-only duplicate review."""
import html, json, os, re, urllib.error, urllib.request
from urllib.parse import urlencode
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self,*args,**kwargs): return None
opener=urllib.request.build_opener(urllib.request.ProxyHandler({}),NoRedirect())
fixture=json.load(open(os.environ['SWIMLOG_WEB_FIXTURE']))
app='swimlog.example.test';origin='https://'+app;ids=fixture['reconciliation'];count=0
def check(value):
    global count
    count+=1
    if not value: raise AssertionError(f'duplicate review HTTP assertion {count} failed')
def request(path,cookie='',data=None,origin_header=None):
    headers={'Host':app}
    if cookie: headers['Cookie']=fixture['name']+'='+cookie
    if origin_header: headers['Origin']=origin_header
    req=urllib.request.Request('http://127.0.0.1:8099'+path,data=None if data is None else urlencode(data).encode(),headers=headers)
    try: response=opener.open(req)
    except urllib.error.HTTPError as error: response=error
    return response.status,response.headers,response.read().decode()
status,headers,body=request('/?screen=duplicates',fixture['cookie'])
check(status==200 and 'Review Duplicate Workouts' in body and 'Garmin' in body and 'Health Connect' in body)
check('no-store' in headers['Cache-Control'] and all(f'value="{ident}"' in body for ident in ids))
for secret in ('PRIVATE_RECONCILIATION_NOTES_CANARY','SECRET_RECONCILIATION_ACTIVITY_ID','PRIVATE_RECONCILIATION_FILENAME'):
    check(secret not in body)
check(request('/?screen=duplicates',fixture['other'])[0]==403)
form=re.search(r'<form method="post" action="/\?action=duplicate_review" class="duplicate-decision">(.*?)</form>',body,re.S).group(1)
def value(name): return html.unescape(re.search(r'name="'+name+r'" value="([^"]*)"',form).group(1))
submit={'workout_a':value('workout_a'),'workout_b':value('workout_b'),'revision':value('revision'),'nonce':value('nonce'),'page':value('page'),'preferred_workout_id':value('preferred_workout_id') if 'name="preferred_workout_id"' in form else str(ids[0]),'operation':'link'}
check(request('/?action=duplicate_review',fixture['cookie'],submit,'https://evil.example.test')[0]==403)
status,headers,_=request('/?action=duplicate_review',fixture['cookie'],submit,origin)
check(status==303 and 'reviewed=linked' in headers.get('Location',''))
status,_,body=request('/?screen=duplicates',fixture['cookie'])
check(status==200 and 'Preferred workout' in body and 'Undo decision' in body)
form=re.search(r'<form method="post" action="/\?action=duplicate_review" class="duplicate-decision">(.*?)</form>',body,re.S).group(1)
undo={key:html.unescape(re.search(r'name="'+key+r'" value="([^"]*)"',form).group(1)) for key in ('workout_a','workout_b','revision','nonce','page')}
undo.update({'operation':'clear','preferred_workout_id':'0'})
status,headers,_=request('/?action=duplicate_review',fixture['cookie'],undo,origin)
check(status==303 and 'reviewed=unreviewed' in headers.get('Location',''))
print(f'Duplicate review HTTP passed {count} assertions.')
