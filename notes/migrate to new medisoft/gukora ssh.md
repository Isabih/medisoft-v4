# gukora ssh

1. Check If Your SSH Key Exists
- reba niba ufitemo id_rsa cg id_rsa.pub
ls -al ~/.ssh
- niba ntayo 
ssh-keygen -t rsa -b 4096 -C "medisoftmercy@gmail.com"
2. Add Your SSH Key to the SSH Agent
- Start the agent: eval "$(ssh-agent -s)"
- Add your SSH key to the agent: ssh-add ~/.ssh/id_rsa
3. Add Your SSH Key to GitHub
- Copy the public key: cat ~/.ssh/id_rsa.pub
4. Test the Connection
- ssh -T git@github.com
5. Hi moulastaffy! You've successfully authenticated, 
# but GitHub does not provide shell access.
- 

