"""Run two independent PHP processes against MySQL/InnoDB; never uses the demo DB."""
import argparse, json, os, subprocess, time
from pathlib import Path
parser=argparse.ArgumentParser()
parser.add_argument('--php', default='php')
args=parser.parse_args()
root=Path(__file__).resolve().parents[2]
env={**os.environ,'DB_CONNECTION':'mysql','DB_DATABASE':'smartpos_race_test','APP_ENV':'testing','CACHE_STORE':'file'}
base=[args.php,str(Path(__file__).with_name('race.php'))]
def run(*parts):
    return subprocess.check_output([*base,*parts],cwd=root,env=env,text=True)
ids=json.loads(run('prepare'))
for product in ('last','duplicate'):
    start=str(time.time()+1)
    processes=[subprocess.Popen([*base,'worker',json.dumps(ids),product,
                 f'race-{ids["branch"]}-{product}-'+(str(i) if product=='last' else 'shared'),start],
                 cwd=root,env=env,text=True,stdout=subprocess.PIPE,stderr=subprocess.PIPE) for i in (1,2)]
    responses=[]
    for p in processes:
        out,err=p.communicate(timeout=30)
        if p.returncode: raise RuntimeError(err+out)
        responses.append(json.loads(out))
    if product=='last': assert sorted(x['status'] for x in responses)==[200,422],responses
    else: assert all(x['status']==200 for x in responses) and responses[0]['response']==responses[1]['response'],responses
    print(product+': PASS '+json.dumps(responses))
print('Ledger verification: '+run('verify',json.dumps(ids)))
